(function () {
'use strict';

var commonjsGlobal = typeof globalThis !== 'undefined' ? globalThis : typeof window !== 'undefined' ? window : typeof global !== 'undefined' ? global : typeof self !== 'undefined' ? self : {};

function createCommonjsModule(fn, module) {
	return module = { exports: {} }, fn(module, module.exports), module.exports;
}

var check = function (it) {
  return it && it.Math == Math && it;
};

// https://github.com/zloirock/core-js/issues/86#issuecomment-115759028
var global_1 =
  // eslint-disable-next-line es/no-global-this -- safe
  check(typeof globalThis == 'object' && globalThis) ||
  check(typeof window == 'object' && window) ||
  // eslint-disable-next-line no-restricted-globals -- safe
  check(typeof self == 'object' && self) ||
  check(typeof commonjsGlobal == 'object' && commonjsGlobal) ||
  // eslint-disable-next-line no-new-func -- fallback
  (function () { return this; })() || Function('return this')();

var setGlobal = function (key, value) {
  try {
    // eslint-disable-next-line es/no-object-defineproperty -- safe
    Object.defineProperty(global_1, key, { value: value, configurable: true, writable: true });
  } catch (error) {
    global_1[key] = value;
  } return value;
};

var SHARED = '__core-js_shared__';
var store = global_1[SHARED] || setGlobal(SHARED, {});

var sharedStore = store;

var shared = createCommonjsModule(function (module) {
(module.exports = function (key, value) {
  return sharedStore[key] || (sharedStore[key] = value !== undefined ? value : {});
})('versions', []).push({
  version: '3.16.1',
  mode:  'global',
  copyright: '© 2021 Denis Pushkarev (zloirock.ru)'
});
});

// `RequireObjectCoercible` abstract operation
// https://tc39.es/ecma262/#sec-requireobjectcoercible
var requireObjectCoercible = function (it) {
  if (it == undefined) throw TypeError("Can't call method on " + it);
  return it;
};

// `ToObject` abstract operation
// https://tc39.es/ecma262/#sec-toobject
var toObject = function (argument) {
  return Object(requireObjectCoercible(argument));
};

var hasOwnProperty = {}.hasOwnProperty;

var has = Object.hasOwn || function hasOwn(it, key) {
  return hasOwnProperty.call(toObject(it), key);
};

var id = 0;
var postfix = Math.random();

var uid = function (key) {
  return 'Symbol(' + String(key === undefined ? '' : key) + ')_' + (++id + postfix).toString(36);
};

var aFunction = function (variable) {
  return typeof variable == 'function' ? variable : undefined;
};

var getBuiltIn = function (namespace, method) {
  return arguments.length < 2 ? aFunction(global_1[namespace]) : global_1[namespace] && global_1[namespace][method];
};

var engineUserAgent = getBuiltIn('navigator', 'userAgent') || '';

var process = global_1.process;
var Deno = global_1.Deno;
var versions = process && process.versions || Deno && Deno.version;
var v8 = versions && versions.v8;
var match, version;

if (v8) {
  match = v8.split('.');
  version = match[0] < 4 ? 1 : match[0] + match[1];
} else if (engineUserAgent) {
  match = engineUserAgent.match(/Edge\/(\d+)/);
  if (!match || match[1] >= 74) {
    match = engineUserAgent.match(/Chrome\/(\d+)/);
    if (match) version = match[1];
  }
}

var engineV8Version = version && +version;

var fails = function (exec) {
  try {
    return !!exec();
  } catch (error) {
    return true;
  }
};

/* eslint-disable es/no-symbol -- required for testing */



// eslint-disable-next-line es/no-object-getownpropertysymbols -- required for testing
var nativeSymbol = !!Object.getOwnPropertySymbols && !fails(function () {
  var symbol = Symbol();
  // Chrome 38 Symbol has incorrect toString conversion
  // `get-own-property-symbols` polyfill symbols converted to object are not Symbol instances
  return !String(symbol) || !(Object(symbol) instanceof Symbol) ||
    // Chrome 38-40 symbols are not inherited from DOM collections prototypes to instances
    !Symbol.sham && engineV8Version && engineV8Version < 41;
});

/* eslint-disable es/no-symbol -- required for testing */


var useSymbolAsUid = nativeSymbol
  && !Symbol.sham
  && typeof Symbol.iterator == 'symbol';

var WellKnownSymbolsStore = shared('wks');
var Symbol$1 = global_1.Symbol;
var createWellKnownSymbol = useSymbolAsUid ? Symbol$1 : Symbol$1 && Symbol$1.withoutSetter || uid;

var wellKnownSymbol = function (name) {
  if (!has(WellKnownSymbolsStore, name) || !(nativeSymbol || typeof WellKnownSymbolsStore[name] == 'string')) {
    if (nativeSymbol && has(Symbol$1, name)) {
      WellKnownSymbolsStore[name] = Symbol$1[name];
    } else {
      WellKnownSymbolsStore[name] = createWellKnownSymbol('Symbol.' + name);
    }
  } return WellKnownSymbolsStore[name];
};

var TO_STRING_TAG = wellKnownSymbol('toStringTag');
var test = {};

test[TO_STRING_TAG] = 'z';

var toStringTagSupport = String(test) === '[object z]';

// Detect IE8's incomplete defineProperty implementation
var descriptors = !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- required for testing
  return Object.defineProperty({}, 1, { get: function () { return 7; } })[1] != 7;
});

var isObject = function (it) {
  return typeof it === 'object' ? it !== null : typeof it === 'function';
};

var document$1 = global_1.document;
// typeof document.createElement is 'object' in old IE
var EXISTS = isObject(document$1) && isObject(document$1.createElement);

var documentCreateElement = function (it) {
  return EXISTS ? document$1.createElement(it) : {};
};

// Thank's IE8 for his funny defineProperty
var ie8DomDefine = !descriptors && !fails(function () {
  // eslint-disable-next-line es/no-object-defineproperty -- requied for testing
  return Object.defineProperty(documentCreateElement('div'), 'a', {
    get: function () { return 7; }
  }).a != 7;
});

var anObject = function (it) {
  if (!isObject(it)) {
    throw TypeError(String(it) + ' is not an object');
  } return it;
};

var isSymbol = useSymbolAsUid ? function (it) {
  return typeof it == 'symbol';
} : function (it) {
  var $Symbol = getBuiltIn('Symbol');
  return typeof $Symbol == 'function' && Object(it) instanceof $Symbol;
};

// `OrdinaryToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-ordinarytoprimitive
var ordinaryToPrimitive = function (input, pref) {
  var fn, val;
  if (pref === 'string' && typeof (fn = input.toString) == 'function' && !isObject(val = fn.call(input))) return val;
  if (typeof (fn = input.valueOf) == 'function' && !isObject(val = fn.call(input))) return val;
  if (pref !== 'string' && typeof (fn = input.toString) == 'function' && !isObject(val = fn.call(input))) return val;
  throw TypeError("Can't convert object to primitive value");
};

var TO_PRIMITIVE = wellKnownSymbol('toPrimitive');

// `ToPrimitive` abstract operation
// https://tc39.es/ecma262/#sec-toprimitive
var toPrimitive = function (input, pref) {
  if (!isObject(input) || isSymbol(input)) return input;
  var exoticToPrim = input[TO_PRIMITIVE];
  var result;
  if (exoticToPrim !== undefined) {
    if (pref === undefined) pref = 'default';
    result = exoticToPrim.call(input, pref);
    if (!isObject(result) || isSymbol(result)) return result;
    throw TypeError("Can't convert object to primitive value");
  }
  if (pref === undefined) pref = 'number';
  return ordinaryToPrimitive(input, pref);
};

// `ToPropertyKey` abstract operation
// https://tc39.es/ecma262/#sec-topropertykey
var toPropertyKey = function (argument) {
  var key = toPrimitive(argument, 'string');
  return isSymbol(key) ? key : String(key);
};

// eslint-disable-next-line es/no-object-defineproperty -- safe
var $defineProperty = Object.defineProperty;

// `Object.defineProperty` method
// https://tc39.es/ecma262/#sec-object.defineproperty
var f = descriptors ? $defineProperty : function defineProperty(O, P, Attributes) {
  anObject(O);
  P = toPropertyKey(P);
  anObject(Attributes);
  if (ie8DomDefine) try {
    return $defineProperty(O, P, Attributes);
  } catch (error) { /* empty */ }
  if ('get' in Attributes || 'set' in Attributes) throw TypeError('Accessors not supported');
  if ('value' in Attributes) O[P] = Attributes.value;
  return O;
};

var objectDefineProperty = {
	f: f
};

var createPropertyDescriptor = function (bitmap, value) {
  return {
    enumerable: !(bitmap & 1),
    configurable: !(bitmap & 2),
    writable: !(bitmap & 4),
    value: value
  };
};

var createNonEnumerableProperty = descriptors ? function (object, key, value) {
  return objectDefineProperty.f(object, key, createPropertyDescriptor(1, value));
} : function (object, key, value) {
  object[key] = value;
  return object;
};

var functionToString = Function.toString;

// this helper broken in `core-js@3.4.1-3.4.4`, so we can't use `shared` helper
if (typeof sharedStore.inspectSource != 'function') {
  sharedStore.inspectSource = function (it) {
    return functionToString.call(it);
  };
}

var inspectSource = sharedStore.inspectSource;

var WeakMap = global_1.WeakMap;

var nativeWeakMap = typeof WeakMap === 'function' && /native code/.test(inspectSource(WeakMap));

var keys = shared('keys');

var sharedKey = function (key) {
  return keys[key] || (keys[key] = uid(key));
};

var hiddenKeys = {};

var OBJECT_ALREADY_INITIALIZED = 'Object already initialized';
var WeakMap$1 = global_1.WeakMap;
var set, get, has$1;

var enforce = function (it) {
  return has$1(it) ? get(it) : set(it, {});
};

var getterFor = function (TYPE) {
  return function (it) {
    var state;
    if (!isObject(it) || (state = get(it)).type !== TYPE) {
      throw TypeError('Incompatible receiver, ' + TYPE + ' required');
    } return state;
  };
};

if (nativeWeakMap || sharedStore.state) {
  var store$1 = sharedStore.state || (sharedStore.state = new WeakMap$1());
  var wmget = store$1.get;
  var wmhas = store$1.has;
  var wmset = store$1.set;
  set = function (it, metadata) {
    if (wmhas.call(store$1, it)) throw new TypeError(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    wmset.call(store$1, it, metadata);
    return metadata;
  };
  get = function (it) {
    return wmget.call(store$1, it) || {};
  };
  has$1 = function (it) {
    return wmhas.call(store$1, it);
  };
} else {
  var STATE = sharedKey('state');
  hiddenKeys[STATE] = true;
  set = function (it, metadata) {
    if (has(it, STATE)) throw new TypeError(OBJECT_ALREADY_INITIALIZED);
    metadata.facade = it;
    createNonEnumerableProperty(it, STATE, metadata);
    return metadata;
  };
  get = function (it) {
    return has(it, STATE) ? it[STATE] : {};
  };
  has$1 = function (it) {
    return has(it, STATE);
  };
}

var internalState = {
  set: set,
  get: get,
  has: has$1,
  enforce: enforce,
  getterFor: getterFor
};

var redefine = createCommonjsModule(function (module) {
var getInternalState = internalState.get;
var enforceInternalState = internalState.enforce;
var TEMPLATE = String(String).split('String');

(module.exports = function (O, key, value, options) {
  var unsafe = options ? !!options.unsafe : false;
  var simple = options ? !!options.enumerable : false;
  var noTargetGet = options ? !!options.noTargetGet : false;
  var state;
  if (typeof value == 'function') {
    if (typeof key == 'string' && !has(value, 'name')) {
      createNonEnumerableProperty(value, 'name', key);
    }
    state = enforceInternalState(value);
    if (!state.source) {
      state.source = TEMPLATE.join(typeof key == 'string' ? key : '');
    }
  }
  if (O === global_1) {
    if (simple) O[key] = value;
    else setGlobal(key, value);
    return;
  } else if (!unsafe) {
    delete O[key];
  } else if (!noTargetGet && O[key]) {
    simple = true;
  }
  if (simple) O[key] = value;
  else createNonEnumerableProperty(O, key, value);
// add fake Function#toString for correct work wrapped methods / constructors with methods like LoDash isNative
})(Function.prototype, 'toString', function toString() {
  return typeof this == 'function' && getInternalState(this).source || inspectSource(this);
});
});

var toString = {}.toString;

var classofRaw = function (it) {
  return toString.call(it).slice(8, -1);
};

var TO_STRING_TAG$1 = wellKnownSymbol('toStringTag');
// ES3 wrong here
var CORRECT_ARGUMENTS = classofRaw(function () { return arguments; }()) == 'Arguments';

// fallback for IE11 Script Access Denied error
var tryGet = function (it, key) {
  try {
    return it[key];
  } catch (error) { /* empty */ }
};

// getting tag from ES6+ `Object.prototype.toString`
var classof = toStringTagSupport ? classofRaw : function (it) {
  var O, tag, result;
  return it === undefined ? 'Undefined' : it === null ? 'Null'
    // @@toStringTag case
    : typeof (tag = tryGet(O = Object(it), TO_STRING_TAG$1)) == 'string' ? tag
    // builtinTag case
    : CORRECT_ARGUMENTS ? classofRaw(O)
    // ES3 arguments fallback
    : (result = classofRaw(O)) == 'Object' && typeof O.callee == 'function' ? 'Arguments' : result;
};

// `Object.prototype.toString` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.tostring
var objectToString = toStringTagSupport ? {}.toString : function toString() {
  return '[object ' + classof(this) + ']';
};

// `Object.prototype.toString` method
// https://tc39.es/ecma262/#sec-object.prototype.tostring
if (!toStringTagSupport) {
  redefine(Object.prototype, 'toString', objectToString, { unsafe: true });
}

var $propertyIsEnumerable = {}.propertyIsEnumerable;
// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// Nashorn ~ JDK8 bug
var NASHORN_BUG = getOwnPropertyDescriptor && !$propertyIsEnumerable.call({ 1: 2 }, 1);

// `Object.prototype.propertyIsEnumerable` method implementation
// https://tc39.es/ecma262/#sec-object.prototype.propertyisenumerable
var f$1 = NASHORN_BUG ? function propertyIsEnumerable(V) {
  var descriptor = getOwnPropertyDescriptor(this, V);
  return !!descriptor && descriptor.enumerable;
} : $propertyIsEnumerable;

var objectPropertyIsEnumerable = {
	f: f$1
};

var split = ''.split;

// fallback for non-array-like ES3 and non-enumerable old V8 strings
var indexedObject = fails(function () {
  // throws an error in rhino, see https://github.com/mozilla/rhino/issues/346
  // eslint-disable-next-line no-prototype-builtins -- safe
  return !Object('z').propertyIsEnumerable(0);
}) ? function (it) {
  return classofRaw(it) == 'String' ? split.call(it, '') : Object(it);
} : Object;

// toObject with fallback for non-array-like ES3 strings



var toIndexedObject = function (it) {
  return indexedObject(requireObjectCoercible(it));
};

// eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
var $getOwnPropertyDescriptor = Object.getOwnPropertyDescriptor;

// `Object.getOwnPropertyDescriptor` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptor
var f$2 = descriptors ? $getOwnPropertyDescriptor : function getOwnPropertyDescriptor(O, P) {
  O = toIndexedObject(O);
  P = toPropertyKey(P);
  if (ie8DomDefine) try {
    return $getOwnPropertyDescriptor(O, P);
  } catch (error) { /* empty */ }
  if (has(O, P)) return createPropertyDescriptor(!objectPropertyIsEnumerable.f.call(O, P), O[P]);
};

var objectGetOwnPropertyDescriptor = {
	f: f$2
};

var ceil = Math.ceil;
var floor = Math.floor;

// `ToInteger` abstract operation
// https://tc39.es/ecma262/#sec-tointeger
var toInteger = function (argument) {
  return isNaN(argument = +argument) ? 0 : (argument > 0 ? floor : ceil)(argument);
};

var min = Math.min;

// `ToLength` abstract operation
// https://tc39.es/ecma262/#sec-tolength
var toLength = function (argument) {
  return argument > 0 ? min(toInteger(argument), 0x1FFFFFFFFFFFFF) : 0; // 2 ** 53 - 1 == 9007199254740991
};

var max = Math.max;
var min$1 = Math.min;

// Helper for a popular repeating case of the spec:
// Let integer be ? ToInteger(index).
// If integer < 0, let result be max((length + integer), 0); else let result be min(integer, length).
var toAbsoluteIndex = function (index, length) {
  var integer = toInteger(index);
  return integer < 0 ? max(integer + length, 0) : min$1(integer, length);
};

// `Array.prototype.{ indexOf, includes }` methods implementation
var createMethod = function (IS_INCLUDES) {
  return function ($this, el, fromIndex) {
    var O = toIndexedObject($this);
    var length = toLength(O.length);
    var index = toAbsoluteIndex(fromIndex, length);
    var value;
    // Array#includes uses SameValueZero equality algorithm
    // eslint-disable-next-line no-self-compare -- NaN check
    if (IS_INCLUDES && el != el) while (length > index) {
      value = O[index++];
      // eslint-disable-next-line no-self-compare -- NaN check
      if (value != value) return true;
    // Array#indexOf ignores holes, Array#includes - not
    } else for (;length > index; index++) {
      if ((IS_INCLUDES || index in O) && O[index] === el) return IS_INCLUDES || index || 0;
    } return !IS_INCLUDES && -1;
  };
};

var arrayIncludes = {
  // `Array.prototype.includes` method
  // https://tc39.es/ecma262/#sec-array.prototype.includes
  includes: createMethod(true),
  // `Array.prototype.indexOf` method
  // https://tc39.es/ecma262/#sec-array.prototype.indexof
  indexOf: createMethod(false)
};

var indexOf = arrayIncludes.indexOf;


var objectKeysInternal = function (object, names) {
  var O = toIndexedObject(object);
  var i = 0;
  var result = [];
  var key;
  for (key in O) !has(hiddenKeys, key) && has(O, key) && result.push(key);
  // Don't enum bug & hidden keys
  while (names.length > i) if (has(O, key = names[i++])) {
    ~indexOf(result, key) || result.push(key);
  }
  return result;
};

// IE8- don't enum bug keys
var enumBugKeys = [
  'constructor',
  'hasOwnProperty',
  'isPrototypeOf',
  'propertyIsEnumerable',
  'toLocaleString',
  'toString',
  'valueOf'
];

var hiddenKeys$1 = enumBugKeys.concat('length', 'prototype');

// `Object.getOwnPropertyNames` method
// https://tc39.es/ecma262/#sec-object.getownpropertynames
// eslint-disable-next-line es/no-object-getownpropertynames -- safe
var f$3 = Object.getOwnPropertyNames || function getOwnPropertyNames(O) {
  return objectKeysInternal(O, hiddenKeys$1);
};

var objectGetOwnPropertyNames = {
	f: f$3
};

// eslint-disable-next-line es/no-object-getownpropertysymbols -- safe
var f$4 = Object.getOwnPropertySymbols;

var objectGetOwnPropertySymbols = {
	f: f$4
};

// all object keys, includes non-enumerable and symbols
var ownKeys = getBuiltIn('Reflect', 'ownKeys') || function ownKeys(it) {
  var keys = objectGetOwnPropertyNames.f(anObject(it));
  var getOwnPropertySymbols = objectGetOwnPropertySymbols.f;
  return getOwnPropertySymbols ? keys.concat(getOwnPropertySymbols(it)) : keys;
};

var copyConstructorProperties = function (target, source) {
  var keys = ownKeys(source);
  var defineProperty = objectDefineProperty.f;
  var getOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
  for (var i = 0; i < keys.length; i++) {
    var key = keys[i];
    if (!has(target, key)) defineProperty(target, key, getOwnPropertyDescriptor(source, key));
  }
};

var replacement = /#|\.prototype\./;

var isForced = function (feature, detection) {
  var value = data[normalize(feature)];
  return value == POLYFILL ? true
    : value == NATIVE ? false
    : typeof detection == 'function' ? fails(detection)
    : !!detection;
};

var normalize = isForced.normalize = function (string) {
  return String(string).replace(replacement, '.').toLowerCase();
};

var data = isForced.data = {};
var NATIVE = isForced.NATIVE = 'N';
var POLYFILL = isForced.POLYFILL = 'P';

var isForced_1 = isForced;

var getOwnPropertyDescriptor$1 = objectGetOwnPropertyDescriptor.f;






/*
  options.target      - name of the target object
  options.global      - target is the global object
  options.stat        - export as static methods of target
  options.proto       - export as prototype methods of target
  options.real        - real prototype method for the `pure` version
  options.forced      - export even if the native feature is available
  options.bind        - bind methods to the target, required for the `pure` version
  options.wrap        - wrap constructors to preventing global pollution, required for the `pure` version
  options.unsafe      - use the simple assignment of property instead of delete + defineProperty
  options.sham        - add a flag to not completely full polyfills
  options.enumerable  - export as enumerable property
  options.noTargetGet - prevent calling a getter on target
*/
var _export = function (options, source) {
  var TARGET = options.target;
  var GLOBAL = options.global;
  var STATIC = options.stat;
  var FORCED, target, key, targetProperty, sourceProperty, descriptor;
  if (GLOBAL) {
    target = global_1;
  } else if (STATIC) {
    target = global_1[TARGET] || setGlobal(TARGET, {});
  } else {
    target = (global_1[TARGET] || {}).prototype;
  }
  if (target) for (key in source) {
    sourceProperty = source[key];
    if (options.noTargetGet) {
      descriptor = getOwnPropertyDescriptor$1(target, key);
      targetProperty = descriptor && descriptor.value;
    } else targetProperty = target[key];
    FORCED = isForced_1(GLOBAL ? key : TARGET + (STATIC ? '.' : '#') + key, options.forced);
    // contained in target
    if (!FORCED && targetProperty !== undefined) {
      if (typeof sourceProperty === typeof targetProperty) continue;
      copyConstructorProperties(sourceProperty, targetProperty);
    }
    // add a flag to not completely full polyfills
    if (options.sham || (targetProperty && targetProperty.sham)) {
      createNonEnumerableProperty(sourceProperty, 'sham', true);
    }
    // extend global
    redefine(target, key, sourceProperty, options);
  }
};

var nativePromiseConstructor = global_1.Promise;

var redefineAll = function (target, src, options) {
  for (var key in src) redefine(target, key, src[key], options);
  return target;
};

var aPossiblePrototype = function (it) {
  if (!isObject(it) && it !== null) {
    throw TypeError("Can't set " + String(it) + ' as a prototype');
  } return it;
};

/* eslint-disable no-proto -- safe */



// `Object.setPrototypeOf` method
// https://tc39.es/ecma262/#sec-object.setprototypeof
// Works with __proto__ only. Old v8 can't work with null proto objects.
// eslint-disable-next-line es/no-object-setprototypeof -- safe
var objectSetPrototypeOf = Object.setPrototypeOf || ('__proto__' in {} ? function () {
  var CORRECT_SETTER = false;
  var test = {};
  var setter;
  try {
    // eslint-disable-next-line es/no-object-getownpropertydescriptor -- safe
    setter = Object.getOwnPropertyDescriptor(Object.prototype, '__proto__').set;
    setter.call(test, []);
    CORRECT_SETTER = test instanceof Array;
  } catch (error) { /* empty */ }
  return function setPrototypeOf(O, proto) {
    anObject(O);
    aPossiblePrototype(proto);
    if (CORRECT_SETTER) setter.call(O, proto);
    else O.__proto__ = proto;
    return O;
  };
}() : undefined);

var defineProperty = objectDefineProperty.f;



var TO_STRING_TAG$2 = wellKnownSymbol('toStringTag');

var setToStringTag = function (it, TAG, STATIC) {
  if (it && !has(it = STATIC ? it : it.prototype, TO_STRING_TAG$2)) {
    defineProperty(it, TO_STRING_TAG$2, { configurable: true, value: TAG });
  }
};

var SPECIES = wellKnownSymbol('species');

var setSpecies = function (CONSTRUCTOR_NAME) {
  var Constructor = getBuiltIn(CONSTRUCTOR_NAME);
  var defineProperty = objectDefineProperty.f;

  if (descriptors && Constructor && !Constructor[SPECIES]) {
    defineProperty(Constructor, SPECIES, {
      configurable: true,
      get: function () { return this; }
    });
  }
};

var aFunction$1 = function (it) {
  if (typeof it != 'function') {
    throw TypeError(String(it) + ' is not a function');
  } return it;
};

var anInstance = function (it, Constructor, name) {
  if (!(it instanceof Constructor)) {
    throw TypeError('Incorrect ' + (name ? name + ' ' : '') + 'invocation');
  } return it;
};

var iterators = {};

var ITERATOR = wellKnownSymbol('iterator');
var ArrayPrototype = Array.prototype;

// check on default Array iterator
var isArrayIteratorMethod = function (it) {
  return it !== undefined && (iterators.Array === it || ArrayPrototype[ITERATOR] === it);
};

// optional / simple context binding
var functionBindContext = function (fn, that, length) {
  aFunction$1(fn);
  if (that === undefined) return fn;
  switch (length) {
    case 0: return function () {
      return fn.call(that);
    };
    case 1: return function (a) {
      return fn.call(that, a);
    };
    case 2: return function (a, b) {
      return fn.call(that, a, b);
    };
    case 3: return function (a, b, c) {
      return fn.call(that, a, b, c);
    };
  }
  return function (/* ...args */) {
    return fn.apply(that, arguments);
  };
};

var ITERATOR$1 = wellKnownSymbol('iterator');

var getIteratorMethod = function (it) {
  if (it != undefined) return it[ITERATOR$1]
    || it['@@iterator']
    || iterators[classof(it)];
};

var iteratorClose = function (iterator) {
  var returnMethod = iterator['return'];
  if (returnMethod !== undefined) {
    return anObject(returnMethod.call(iterator)).value;
  }
};

var Result = function (stopped, result) {
  this.stopped = stopped;
  this.result = result;
};

var iterate = function (iterable, unboundFunction, options) {
  var that = options && options.that;
  var AS_ENTRIES = !!(options && options.AS_ENTRIES);
  var IS_ITERATOR = !!(options && options.IS_ITERATOR);
  var INTERRUPTED = !!(options && options.INTERRUPTED);
  var fn = functionBindContext(unboundFunction, that, 1 + AS_ENTRIES + INTERRUPTED);
  var iterator, iterFn, index, length, result, next, step;

  var stop = function (condition) {
    if (iterator) iteratorClose(iterator);
    return new Result(true, condition);
  };

  var callFn = function (value) {
    if (AS_ENTRIES) {
      anObject(value);
      return INTERRUPTED ? fn(value[0], value[1], stop) : fn(value[0], value[1]);
    } return INTERRUPTED ? fn(value, stop) : fn(value);
  };

  if (IS_ITERATOR) {
    iterator = iterable;
  } else {
    iterFn = getIteratorMethod(iterable);
    if (typeof iterFn != 'function') throw TypeError('Target is not iterable');
    // optimisation for array iterators
    if (isArrayIteratorMethod(iterFn)) {
      for (index = 0, length = toLength(iterable.length); length > index; index++) {
        result = callFn(iterable[index]);
        if (result && result instanceof Result) return result;
      } return new Result(false);
    }
    iterator = iterFn.call(iterable);
  }

  next = iterator.next;
  while (!(step = next.call(iterator)).done) {
    try {
      result = callFn(step.value);
    } catch (error) {
      iteratorClose(iterator);
      throw error;
    }
    if (typeof result == 'object' && result && result instanceof Result) return result;
  } return new Result(false);
};

var ITERATOR$2 = wellKnownSymbol('iterator');
var SAFE_CLOSING = false;

try {
  var called = 0;
  var iteratorWithReturn = {
    next: function () {
      return { done: !!called++ };
    },
    'return': function () {
      SAFE_CLOSING = true;
    }
  };
  iteratorWithReturn[ITERATOR$2] = function () {
    return this;
  };
  // eslint-disable-next-line es/no-array-from, no-throw-literal -- required for testing
  Array.from(iteratorWithReturn, function () { throw 2; });
} catch (error) { /* empty */ }

var checkCorrectnessOfIteration = function (exec, SKIP_CLOSING) {
  if (!SKIP_CLOSING && !SAFE_CLOSING) return false;
  var ITERATION_SUPPORT = false;
  try {
    var object = {};
    object[ITERATOR$2] = function () {
      return {
        next: function () {
          return { done: ITERATION_SUPPORT = true };
        }
      };
    };
    exec(object);
  } catch (error) { /* empty */ }
  return ITERATION_SUPPORT;
};

var SPECIES$1 = wellKnownSymbol('species');

// `SpeciesConstructor` abstract operation
// https://tc39.es/ecma262/#sec-speciesconstructor
var speciesConstructor = function (O, defaultConstructor) {
  var C = anObject(O).constructor;
  var S;
  return C === undefined || (S = anObject(C)[SPECIES$1]) == undefined ? defaultConstructor : aFunction$1(S);
};

var html = getBuiltIn('document', 'documentElement');

var engineIsIos = /(?:iphone|ipod|ipad).*applewebkit/i.test(engineUserAgent);

var engineIsNode = classofRaw(global_1.process) == 'process';

var set$1 = global_1.setImmediate;
var clear = global_1.clearImmediate;
var process$1 = global_1.process;
var MessageChannel = global_1.MessageChannel;
var Dispatch = global_1.Dispatch;
var counter = 0;
var queue = {};
var ONREADYSTATECHANGE = 'onreadystatechange';
var location, defer, channel, port;

try {
  // Deno throws a ReferenceError on `location` access without `--location` flag
  location = global_1.location;
} catch (error) { /* empty */ }

var run = function (id) {
  // eslint-disable-next-line no-prototype-builtins -- safe
  if (queue.hasOwnProperty(id)) {
    var fn = queue[id];
    delete queue[id];
    fn();
  }
};

var runner = function (id) {
  return function () {
    run(id);
  };
};

var listener = function (event) {
  run(event.data);
};

var post = function (id) {
  // old engines have not location.origin
  global_1.postMessage(String(id), location.protocol + '//' + location.host);
};

// Node.js 0.9+ & IE10+ has setImmediate, otherwise:
if (!set$1 || !clear) {
  set$1 = function setImmediate(fn) {
    var args = [];
    var argumentsLength = arguments.length;
    var i = 1;
    while (argumentsLength > i) args.push(arguments[i++]);
    queue[++counter] = function () {
      // eslint-disable-next-line no-new-func -- spec requirement
      (typeof fn == 'function' ? fn : Function(fn)).apply(undefined, args);
    };
    defer(counter);
    return counter;
  };
  clear = function clearImmediate(id) {
    delete queue[id];
  };
  // Node.js 0.8-
  if (engineIsNode) {
    defer = function (id) {
      process$1.nextTick(runner(id));
    };
  // Sphere (JS game engine) Dispatch API
  } else if (Dispatch && Dispatch.now) {
    defer = function (id) {
      Dispatch.now(runner(id));
    };
  // Browsers with MessageChannel, includes WebWorkers
  // except iOS - https://github.com/zloirock/core-js/issues/624
  } else if (MessageChannel && !engineIsIos) {
    channel = new MessageChannel();
    port = channel.port2;
    channel.port1.onmessage = listener;
    defer = functionBindContext(port.postMessage, port, 1);
  // Browsers with postMessage, skip WebWorkers
  // IE8 has postMessage, but it's sync & typeof its postMessage is 'object'
  } else if (
    global_1.addEventListener &&
    typeof postMessage == 'function' &&
    !global_1.importScripts &&
    location && location.protocol !== 'file:' &&
    !fails(post)
  ) {
    defer = post;
    global_1.addEventListener('message', listener, false);
  // IE8-
  } else if (ONREADYSTATECHANGE in documentCreateElement('script')) {
    defer = function (id) {
      html.appendChild(documentCreateElement('script'))[ONREADYSTATECHANGE] = function () {
        html.removeChild(this);
        run(id);
      };
    };
  // Rest old browsers
  } else {
    defer = function (id) {
      setTimeout(runner(id), 0);
    };
  }
}

var task = {
  set: set$1,
  clear: clear
};

var engineIsIosPebble = /iphone|ipod|ipad/i.test(engineUserAgent) && global_1.Pebble !== undefined;

var engineIsWebosWebkit = /web0s(?!.*chrome)/i.test(engineUserAgent);

var getOwnPropertyDescriptor$2 = objectGetOwnPropertyDescriptor.f;
var macrotask = task.set;





var MutationObserver = global_1.MutationObserver || global_1.WebKitMutationObserver;
var document$2 = global_1.document;
var process$2 = global_1.process;
var Promise$1 = global_1.Promise;
// Node.js 11 shows ExperimentalWarning on getting `queueMicrotask`
var queueMicrotaskDescriptor = getOwnPropertyDescriptor$2(global_1, 'queueMicrotask');
var queueMicrotask = queueMicrotaskDescriptor && queueMicrotaskDescriptor.value;

var flush, head, last, notify, toggle, node, promise, then;

// modern engines have queueMicrotask method
if (!queueMicrotask) {
  flush = function () {
    var parent, fn;
    if (engineIsNode && (parent = process$2.domain)) parent.exit();
    while (head) {
      fn = head.fn;
      head = head.next;
      try {
        fn();
      } catch (error) {
        if (head) notify();
        else last = undefined;
        throw error;
      }
    } last = undefined;
    if (parent) parent.enter();
  };

  // browsers with MutationObserver, except iOS - https://github.com/zloirock/core-js/issues/339
  // also except WebOS Webkit https://github.com/zloirock/core-js/issues/898
  if (!engineIsIos && !engineIsNode && !engineIsWebosWebkit && MutationObserver && document$2) {
    toggle = true;
    node = document$2.createTextNode('');
    new MutationObserver(flush).observe(node, { characterData: true });
    notify = function () {
      node.data = toggle = !toggle;
    };
  // environments with maybe non-completely correct, but existent Promise
  } else if (!engineIsIosPebble && Promise$1 && Promise$1.resolve) {
    // Promise.resolve without an argument throws an error in LG WebOS 2
    promise = Promise$1.resolve(undefined);
    // workaround of WebKit ~ iOS Safari 10.1 bug
    promise.constructor = Promise$1;
    then = promise.then;
    notify = function () {
      then.call(promise, flush);
    };
  // Node.js without promises
  } else if (engineIsNode) {
    notify = function () {
      process$2.nextTick(flush);
    };
  // for other environments - macrotask based on:
  // - setImmediate
  // - MessageChannel
  // - window.postMessag
  // - onreadystatechange
  // - setTimeout
  } else {
    notify = function () {
      // strange IE + webpack dev server bug - use .call(global)
      macrotask.call(global_1, flush);
    };
  }
}

var microtask = queueMicrotask || function (fn) {
  var task = { fn: fn, next: undefined };
  if (last) last.next = task;
  if (!head) {
    head = task;
    notify();
  } last = task;
};

var PromiseCapability = function (C) {
  var resolve, reject;
  this.promise = new C(function ($$resolve, $$reject) {
    if (resolve !== undefined || reject !== undefined) throw TypeError('Bad Promise constructor');
    resolve = $$resolve;
    reject = $$reject;
  });
  this.resolve = aFunction$1(resolve);
  this.reject = aFunction$1(reject);
};

// `NewPromiseCapability` abstract operation
// https://tc39.es/ecma262/#sec-newpromisecapability
var f$5 = function (C) {
  return new PromiseCapability(C);
};

var newPromiseCapability = {
	f: f$5
};

var promiseResolve = function (C, x) {
  anObject(C);
  if (isObject(x) && x.constructor === C) return x;
  var promiseCapability = newPromiseCapability.f(C);
  var resolve = promiseCapability.resolve;
  resolve(x);
  return promiseCapability.promise;
};

var hostReportErrors = function (a, b) {
  var console = global_1.console;
  if (console && console.error) {
    arguments.length === 1 ? console.error(a) : console.error(a, b);
  }
};

var perform = function (exec) {
  try {
    return { error: false, value: exec() };
  } catch (error) {
    return { error: true, value: error };
  }
};

var engineIsBrowser = typeof window == 'object';

var task$1 = task.set;












var SPECIES$2 = wellKnownSymbol('species');
var PROMISE = 'Promise';
var getInternalState = internalState.get;
var setInternalState = internalState.set;
var getInternalPromiseState = internalState.getterFor(PROMISE);
var NativePromisePrototype = nativePromiseConstructor && nativePromiseConstructor.prototype;
var PromiseConstructor = nativePromiseConstructor;
var PromiseConstructorPrototype = NativePromisePrototype;
var TypeError$1 = global_1.TypeError;
var document$3 = global_1.document;
var process$3 = global_1.process;
var newPromiseCapability$1 = newPromiseCapability.f;
var newGenericPromiseCapability = newPromiseCapability$1;
var DISPATCH_EVENT = !!(document$3 && document$3.createEvent && global_1.dispatchEvent);
var NATIVE_REJECTION_EVENT = typeof PromiseRejectionEvent == 'function';
var UNHANDLED_REJECTION = 'unhandledrejection';
var REJECTION_HANDLED = 'rejectionhandled';
var PENDING = 0;
var FULFILLED = 1;
var REJECTED = 2;
var HANDLED = 1;
var UNHANDLED = 2;
var SUBCLASSING = false;
var Internal, OwnPromiseCapability, PromiseWrapper, nativeThen;

var FORCED = isForced_1(PROMISE, function () {
  var PROMISE_CONSTRUCTOR_SOURCE = inspectSource(PromiseConstructor);
  var GLOBAL_CORE_JS_PROMISE = PROMISE_CONSTRUCTOR_SOURCE !== String(PromiseConstructor);
  // V8 6.6 (Node 10 and Chrome 66) have a bug with resolving custom thenables
  // https://bugs.chromium.org/p/chromium/issues/detail?id=830565
  // We can't detect it synchronously, so just check versions
  if (!GLOBAL_CORE_JS_PROMISE && engineV8Version === 66) return true;
  // We can't use @@species feature detection in V8 since it causes
  // deoptimization and performance degradation
  // https://github.com/zloirock/core-js/issues/679
  if (engineV8Version >= 51 && /native code/.test(PROMISE_CONSTRUCTOR_SOURCE)) return false;
  // Detect correctness of subclassing with @@species support
  var promise = new PromiseConstructor(function (resolve) { resolve(1); });
  var FakePromise = function (exec) {
    exec(function () { /* empty */ }, function () { /* empty */ });
  };
  var constructor = promise.constructor = {};
  constructor[SPECIES$2] = FakePromise;
  SUBCLASSING = promise.then(function () { /* empty */ }) instanceof FakePromise;
  if (!SUBCLASSING) return true;
  // Unhandled rejections tracking support, NodeJS Promise without it fails @@species test
  return !GLOBAL_CORE_JS_PROMISE && engineIsBrowser && !NATIVE_REJECTION_EVENT;
});

var INCORRECT_ITERATION = FORCED || !checkCorrectnessOfIteration(function (iterable) {
  PromiseConstructor.all(iterable)['catch'](function () { /* empty */ });
});

// helpers
var isThenable = function (it) {
  var then;
  return isObject(it) && typeof (then = it.then) == 'function' ? then : false;
};

var notify$1 = function (state, isReject) {
  if (state.notified) return;
  state.notified = true;
  var chain = state.reactions;
  microtask(function () {
    var value = state.value;
    var ok = state.state == FULFILLED;
    var index = 0;
    // variable length - can't use forEach
    while (chain.length > index) {
      var reaction = chain[index++];
      var handler = ok ? reaction.ok : reaction.fail;
      var resolve = reaction.resolve;
      var reject = reaction.reject;
      var domain = reaction.domain;
      var result, then, exited;
      try {
        if (handler) {
          if (!ok) {
            if (state.rejection === UNHANDLED) onHandleUnhandled(state);
            state.rejection = HANDLED;
          }
          if (handler === true) result = value;
          else {
            if (domain) domain.enter();
            result = handler(value); // can throw
            if (domain) {
              domain.exit();
              exited = true;
            }
          }
          if (result === reaction.promise) {
            reject(TypeError$1('Promise-chain cycle'));
          } else if (then = isThenable(result)) {
            then.call(result, resolve, reject);
          } else resolve(result);
        } else reject(value);
      } catch (error) {
        if (domain && !exited) domain.exit();
        reject(error);
      }
    }
    state.reactions = [];
    state.notified = false;
    if (isReject && !state.rejection) onUnhandled(state);
  });
};

var dispatchEvent = function (name, promise, reason) {
  var event, handler;
  if (DISPATCH_EVENT) {
    event = document$3.createEvent('Event');
    event.promise = promise;
    event.reason = reason;
    event.initEvent(name, false, true);
    global_1.dispatchEvent(event);
  } else event = { promise: promise, reason: reason };
  if (!NATIVE_REJECTION_EVENT && (handler = global_1['on' + name])) handler(event);
  else if (name === UNHANDLED_REJECTION) hostReportErrors('Unhandled promise rejection', reason);
};

var onUnhandled = function (state) {
  task$1.call(global_1, function () {
    var promise = state.facade;
    var value = state.value;
    var IS_UNHANDLED = isUnhandled(state);
    var result;
    if (IS_UNHANDLED) {
      result = perform(function () {
        if (engineIsNode) {
          process$3.emit('unhandledRejection', value, promise);
        } else dispatchEvent(UNHANDLED_REJECTION, promise, value);
      });
      // Browsers should not trigger `rejectionHandled` event if it was handled here, NodeJS - should
      state.rejection = engineIsNode || isUnhandled(state) ? UNHANDLED : HANDLED;
      if (result.error) throw result.value;
    }
  });
};

var isUnhandled = function (state) {
  return state.rejection !== HANDLED && !state.parent;
};

var onHandleUnhandled = function (state) {
  task$1.call(global_1, function () {
    var promise = state.facade;
    if (engineIsNode) {
      process$3.emit('rejectionHandled', promise);
    } else dispatchEvent(REJECTION_HANDLED, promise, state.value);
  });
};

var bind = function (fn, state, unwrap) {
  return function (value) {
    fn(state, value, unwrap);
  };
};

var internalReject = function (state, value, unwrap) {
  if (state.done) return;
  state.done = true;
  if (unwrap) state = unwrap;
  state.value = value;
  state.state = REJECTED;
  notify$1(state, true);
};

var internalResolve = function (state, value, unwrap) {
  if (state.done) return;
  state.done = true;
  if (unwrap) state = unwrap;
  try {
    if (state.facade === value) throw TypeError$1("Promise can't be resolved itself");
    var then = isThenable(value);
    if (then) {
      microtask(function () {
        var wrapper = { done: false };
        try {
          then.call(value,
            bind(internalResolve, wrapper, state),
            bind(internalReject, wrapper, state)
          );
        } catch (error) {
          internalReject(wrapper, error, state);
        }
      });
    } else {
      state.value = value;
      state.state = FULFILLED;
      notify$1(state, false);
    }
  } catch (error) {
    internalReject({ done: false }, error, state);
  }
};

// constructor polyfill
if (FORCED) {
  // 25.4.3.1 Promise(executor)
  PromiseConstructor = function Promise(executor) {
    anInstance(this, PromiseConstructor, PROMISE);
    aFunction$1(executor);
    Internal.call(this);
    var state = getInternalState(this);
    try {
      executor(bind(internalResolve, state), bind(internalReject, state));
    } catch (error) {
      internalReject(state, error);
    }
  };
  PromiseConstructorPrototype = PromiseConstructor.prototype;
  // eslint-disable-next-line no-unused-vars -- required for `.length`
  Internal = function Promise(executor) {
    setInternalState(this, {
      type: PROMISE,
      done: false,
      notified: false,
      parent: false,
      reactions: [],
      rejection: false,
      state: PENDING,
      value: undefined
    });
  };
  Internal.prototype = redefineAll(PromiseConstructorPrototype, {
    // `Promise.prototype.then` method
    // https://tc39.es/ecma262/#sec-promise.prototype.then
    then: function then(onFulfilled, onRejected) {
      var state = getInternalPromiseState(this);
      var reaction = newPromiseCapability$1(speciesConstructor(this, PromiseConstructor));
      reaction.ok = typeof onFulfilled == 'function' ? onFulfilled : true;
      reaction.fail = typeof onRejected == 'function' && onRejected;
      reaction.domain = engineIsNode ? process$3.domain : undefined;
      state.parent = true;
      state.reactions.push(reaction);
      if (state.state != PENDING) notify$1(state, false);
      return reaction.promise;
    },
    // `Promise.prototype.catch` method
    // https://tc39.es/ecma262/#sec-promise.prototype.catch
    'catch': function (onRejected) {
      return this.then(undefined, onRejected);
    }
  });
  OwnPromiseCapability = function () {
    var promise = new Internal();
    var state = getInternalState(promise);
    this.promise = promise;
    this.resolve = bind(internalResolve, state);
    this.reject = bind(internalReject, state);
  };
  newPromiseCapability.f = newPromiseCapability$1 = function (C) {
    return C === PromiseConstructor || C === PromiseWrapper
      ? new OwnPromiseCapability(C)
      : newGenericPromiseCapability(C);
  };

  if ( typeof nativePromiseConstructor == 'function' && NativePromisePrototype !== Object.prototype) {
    nativeThen = NativePromisePrototype.then;

    if (!SUBCLASSING) {
      // make `Promise#then` return a polyfilled `Promise` for native promise-based APIs
      redefine(NativePromisePrototype, 'then', function then(onFulfilled, onRejected) {
        var that = this;
        return new PromiseConstructor(function (resolve, reject) {
          nativeThen.call(that, resolve, reject);
        }).then(onFulfilled, onRejected);
      // https://github.com/zloirock/core-js/issues/640
      }, { unsafe: true });

      // makes sure that native promise-based APIs `Promise#catch` properly works with patched `Promise#then`
      redefine(NativePromisePrototype, 'catch', PromiseConstructorPrototype['catch'], { unsafe: true });
    }

    // make `.constructor === Promise` work for native promise-based APIs
    try {
      delete NativePromisePrototype.constructor;
    } catch (error) { /* empty */ }

    // make `instanceof Promise` work for native promise-based APIs
    if (objectSetPrototypeOf) {
      objectSetPrototypeOf(NativePromisePrototype, PromiseConstructorPrototype);
    }
  }
}

_export({ global: true, wrap: true, forced: FORCED }, {
  Promise: PromiseConstructor
});

setToStringTag(PromiseConstructor, PROMISE, false);
setSpecies(PROMISE);

PromiseWrapper = getBuiltIn(PROMISE);

// statics
_export({ target: PROMISE, stat: true, forced: FORCED }, {
  // `Promise.reject` method
  // https://tc39.es/ecma262/#sec-promise.reject
  reject: function reject(r) {
    var capability = newPromiseCapability$1(this);
    capability.reject.call(undefined, r);
    return capability.promise;
  }
});

_export({ target: PROMISE, stat: true, forced:  FORCED }, {
  // `Promise.resolve` method
  // https://tc39.es/ecma262/#sec-promise.resolve
  resolve: function resolve(x) {
    return promiseResolve( this, x);
  }
});

_export({ target: PROMISE, stat: true, forced: INCORRECT_ITERATION }, {
  // `Promise.all` method
  // https://tc39.es/ecma262/#sec-promise.all
  all: function all(iterable) {
    var C = this;
    var capability = newPromiseCapability$1(C);
    var resolve = capability.resolve;
    var reject = capability.reject;
    var result = perform(function () {
      var $promiseResolve = aFunction$1(C.resolve);
      var values = [];
      var counter = 0;
      var remaining = 1;
      iterate(iterable, function (promise) {
        var index = counter++;
        var alreadyCalled = false;
        values.push(undefined);
        remaining++;
        $promiseResolve.call(C, promise).then(function (value) {
          if (alreadyCalled) return;
          alreadyCalled = true;
          values[index] = value;
          --remaining || resolve(values);
        }, reject);
      });
      --remaining || resolve(values);
    });
    if (result.error) reject(result.value);
    return capability.promise;
  },
  // `Promise.race` method
  // https://tc39.es/ecma262/#sec-promise.race
  race: function race(iterable) {
    var C = this;
    var capability = newPromiseCapability$1(C);
    var reject = capability.reject;
    var result = perform(function () {
      var $promiseResolve = aFunction$1(C.resolve);
      iterate(iterable, function (promise) {
        $promiseResolve.call(C, promise).then(capability.resolve, reject);
      });
    });
    if (result.error) reject(result.value);
    return capability.promise;
  }
});

// `Object.keys` method
// https://tc39.es/ecma262/#sec-object.keys
// eslint-disable-next-line es/no-object-keys -- safe
var objectKeys = Object.keys || function keys(O) {
  return objectKeysInternal(O, enumBugKeys);
};

var FAILS_ON_PRIMITIVES = fails(function () { objectKeys(1); });

// `Object.keys` method
// https://tc39.es/ecma262/#sec-object.keys
_export({ target: 'Object', stat: true, forced: FAILS_ON_PRIMITIVES }, {
  keys: function keys(it) {
    return objectKeys(toObject(it));
  }
});

// `IsArray` abstract operation
// https://tc39.es/ecma262/#sec-isarray
// eslint-disable-next-line es/no-array-isarray -- safe
var isArray = Array.isArray || function isArray(arg) {
  return classofRaw(arg) == 'Array';
};

var toString_1 = function (argument) {
  if (isSymbol(argument)) throw TypeError('Cannot convert a Symbol value to a string');
  return String(argument);
};

// `Object.defineProperties` method
// https://tc39.es/ecma262/#sec-object.defineproperties
// eslint-disable-next-line es/no-object-defineproperties -- safe
var objectDefineProperties = descriptors ? Object.defineProperties : function defineProperties(O, Properties) {
  anObject(O);
  var keys = objectKeys(Properties);
  var length = keys.length;
  var index = 0;
  var key;
  while (length > index) objectDefineProperty.f(O, key = keys[index++], Properties[key]);
  return O;
};

/* global ActiveXObject -- old IE, WSH */








var GT = '>';
var LT = '<';
var PROTOTYPE = 'prototype';
var SCRIPT = 'script';
var IE_PROTO = sharedKey('IE_PROTO');

var EmptyConstructor = function () { /* empty */ };

var scriptTag = function (content) {
  return LT + SCRIPT + GT + content + LT + '/' + SCRIPT + GT;
};

// Create object with fake `null` prototype: use ActiveX Object with cleared prototype
var NullProtoObjectViaActiveX = function (activeXDocument) {
  activeXDocument.write(scriptTag(''));
  activeXDocument.close();
  var temp = activeXDocument.parentWindow.Object;
  activeXDocument = null; // avoid memory leak
  return temp;
};

// Create object with fake `null` prototype: use iframe Object with cleared prototype
var NullProtoObjectViaIFrame = function () {
  // Thrash, waste and sodomy: IE GC bug
  var iframe = documentCreateElement('iframe');
  var JS = 'java' + SCRIPT + ':';
  var iframeDocument;
  if (iframe.style) {
    iframe.style.display = 'none';
    html.appendChild(iframe);
    // https://github.com/zloirock/core-js/issues/475
    iframe.src = String(JS);
    iframeDocument = iframe.contentWindow.document;
    iframeDocument.open();
    iframeDocument.write(scriptTag('document.F=Object'));
    iframeDocument.close();
    return iframeDocument.F;
  }
};

// Check for document.domain and active x support
// No need to use active x approach when document.domain is not set
// see https://github.com/es-shims/es5-shim/issues/150
// variation of https://github.com/kitcambridge/es5-shim/commit/4f738ac066346
// avoid IE GC bug
var activeXDocument;
var NullProtoObject = function () {
  try {
    activeXDocument = new ActiveXObject('htmlfile');
  } catch (error) { /* ignore */ }
  NullProtoObject = document.domain && activeXDocument ?
    NullProtoObjectViaActiveX(activeXDocument) : // old IE
    NullProtoObjectViaIFrame() ||
    NullProtoObjectViaActiveX(activeXDocument); // WSH
  var length = enumBugKeys.length;
  while (length--) delete NullProtoObject[PROTOTYPE][enumBugKeys[length]];
  return NullProtoObject();
};

hiddenKeys[IE_PROTO] = true;

// `Object.create` method
// https://tc39.es/ecma262/#sec-object.create
var objectCreate = Object.create || function create(O, Properties) {
  var result;
  if (O !== null) {
    EmptyConstructor[PROTOTYPE] = anObject(O);
    result = new EmptyConstructor();
    EmptyConstructor[PROTOTYPE] = null;
    // add "__proto__" for Object.getPrototypeOf polyfill
    result[IE_PROTO] = O;
  } else result = NullProtoObject();
  return Properties === undefined ? result : objectDefineProperties(result, Properties);
};

/* eslint-disable es/no-object-getownpropertynames -- safe */

var $getOwnPropertyNames = objectGetOwnPropertyNames.f;

var toString$1 = {}.toString;

var windowNames = typeof window == 'object' && window && Object.getOwnPropertyNames
  ? Object.getOwnPropertyNames(window) : [];

var getWindowNames = function (it) {
  try {
    return $getOwnPropertyNames(it);
  } catch (error) {
    return windowNames.slice();
  }
};

// fallback for IE11 buggy Object.getOwnPropertyNames with iframe and window
var f$6 = function getOwnPropertyNames(it) {
  return windowNames && toString$1.call(it) == '[object Window]'
    ? getWindowNames(it)
    : $getOwnPropertyNames(toIndexedObject(it));
};

var objectGetOwnPropertyNamesExternal = {
	f: f$6
};

var f$7 = wellKnownSymbol;

var wellKnownSymbolWrapped = {
	f: f$7
};

var path = global_1;

var defineProperty$1 = objectDefineProperty.f;

var defineWellKnownSymbol = function (NAME) {
  var Symbol = path.Symbol || (path.Symbol = {});
  if (!has(Symbol, NAME)) defineProperty$1(Symbol, NAME, {
    value: wellKnownSymbolWrapped.f(NAME)
  });
};

var SPECIES$3 = wellKnownSymbol('species');

// a part of `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesConstructor = function (originalArray) {
  var C;
  if (isArray(originalArray)) {
    C = originalArray.constructor;
    // cross-realm fallback
    if (typeof C == 'function' && (C === Array || isArray(C.prototype))) C = undefined;
    else if (isObject(C)) {
      C = C[SPECIES$3];
      if (C === null) C = undefined;
    }
  } return C === undefined ? Array : C;
};

// `ArraySpeciesCreate` abstract operation
// https://tc39.es/ecma262/#sec-arrayspeciescreate
var arraySpeciesCreate = function (originalArray, length) {
  return new (arraySpeciesConstructor(originalArray))(length === 0 ? 0 : length);
};

var push = [].push;

// `Array.prototype.{ forEach, map, filter, some, every, find, findIndex, filterReject }` methods implementation
var createMethod$1 = function (TYPE) {
  var IS_MAP = TYPE == 1;
  var IS_FILTER = TYPE == 2;
  var IS_SOME = TYPE == 3;
  var IS_EVERY = TYPE == 4;
  var IS_FIND_INDEX = TYPE == 6;
  var IS_FILTER_REJECT = TYPE == 7;
  var NO_HOLES = TYPE == 5 || IS_FIND_INDEX;
  return function ($this, callbackfn, that, specificCreate) {
    var O = toObject($this);
    var self = indexedObject(O);
    var boundFunction = functionBindContext(callbackfn, that, 3);
    var length = toLength(self.length);
    var index = 0;
    var create = specificCreate || arraySpeciesCreate;
    var target = IS_MAP ? create($this, length) : IS_FILTER || IS_FILTER_REJECT ? create($this, 0) : undefined;
    var value, result;
    for (;length > index; index++) if (NO_HOLES || index in self) {
      value = self[index];
      result = boundFunction(value, index, O);
      if (TYPE) {
        if (IS_MAP) target[index] = result; // map
        else if (result) switch (TYPE) {
          case 3: return true;              // some
          case 5: return value;             // find
          case 6: return index;             // findIndex
          case 2: push.call(target, value); // filter
        } else switch (TYPE) {
          case 4: return false;             // every
          case 7: push.call(target, value); // filterReject
        }
      }
    }
    return IS_FIND_INDEX ? -1 : IS_SOME || IS_EVERY ? IS_EVERY : target;
  };
};

var arrayIteration = {
  // `Array.prototype.forEach` method
  // https://tc39.es/ecma262/#sec-array.prototype.foreach
  forEach: createMethod$1(0),
  // `Array.prototype.map` method
  // https://tc39.es/ecma262/#sec-array.prototype.map
  map: createMethod$1(1),
  // `Array.prototype.filter` method
  // https://tc39.es/ecma262/#sec-array.prototype.filter
  filter: createMethod$1(2),
  // `Array.prototype.some` method
  // https://tc39.es/ecma262/#sec-array.prototype.some
  some: createMethod$1(3),
  // `Array.prototype.every` method
  // https://tc39.es/ecma262/#sec-array.prototype.every
  every: createMethod$1(4),
  // `Array.prototype.find` method
  // https://tc39.es/ecma262/#sec-array.prototype.find
  find: createMethod$1(5),
  // `Array.prototype.findIndex` method
  // https://tc39.es/ecma262/#sec-array.prototype.findIndex
  findIndex: createMethod$1(6),
  // `Array.prototype.filterReject` method
  // https://github.com/tc39/proposal-array-filtering
  filterReject: createMethod$1(7)
};

var $forEach = arrayIteration.forEach;

var HIDDEN = sharedKey('hidden');
var SYMBOL = 'Symbol';
var PROTOTYPE$1 = 'prototype';
var TO_PRIMITIVE$1 = wellKnownSymbol('toPrimitive');
var setInternalState$1 = internalState.set;
var getInternalState$1 = internalState.getterFor(SYMBOL);
var ObjectPrototype = Object[PROTOTYPE$1];
var $Symbol = global_1.Symbol;
var $stringify = getBuiltIn('JSON', 'stringify');
var nativeGetOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
var nativeDefineProperty = objectDefineProperty.f;
var nativeGetOwnPropertyNames = objectGetOwnPropertyNamesExternal.f;
var nativePropertyIsEnumerable = objectPropertyIsEnumerable.f;
var AllSymbols = shared('symbols');
var ObjectPrototypeSymbols = shared('op-symbols');
var StringToSymbolRegistry = shared('string-to-symbol-registry');
var SymbolToStringRegistry = shared('symbol-to-string-registry');
var WellKnownSymbolsStore$1 = shared('wks');
var QObject = global_1.QObject;
// Don't use setters in Qt Script, https://github.com/zloirock/core-js/issues/173
var USE_SETTER = !QObject || !QObject[PROTOTYPE$1] || !QObject[PROTOTYPE$1].findChild;

// fallback for old Android, https://code.google.com/p/v8/issues/detail?id=687
var setSymbolDescriptor = descriptors && fails(function () {
  return objectCreate(nativeDefineProperty({}, 'a', {
    get: function () { return nativeDefineProperty(this, 'a', { value: 7 }).a; }
  })).a != 7;
}) ? function (O, P, Attributes) {
  var ObjectPrototypeDescriptor = nativeGetOwnPropertyDescriptor(ObjectPrototype, P);
  if (ObjectPrototypeDescriptor) delete ObjectPrototype[P];
  nativeDefineProperty(O, P, Attributes);
  if (ObjectPrototypeDescriptor && O !== ObjectPrototype) {
    nativeDefineProperty(ObjectPrototype, P, ObjectPrototypeDescriptor);
  }
} : nativeDefineProperty;

var wrap = function (tag, description) {
  var symbol = AllSymbols[tag] = objectCreate($Symbol[PROTOTYPE$1]);
  setInternalState$1(symbol, {
    type: SYMBOL,
    tag: tag,
    description: description
  });
  if (!descriptors) symbol.description = description;
  return symbol;
};

var $defineProperty$1 = function defineProperty(O, P, Attributes) {
  if (O === ObjectPrototype) $defineProperty$1(ObjectPrototypeSymbols, P, Attributes);
  anObject(O);
  var key = toPropertyKey(P);
  anObject(Attributes);
  if (has(AllSymbols, key)) {
    if (!Attributes.enumerable) {
      if (!has(O, HIDDEN)) nativeDefineProperty(O, HIDDEN, createPropertyDescriptor(1, {}));
      O[HIDDEN][key] = true;
    } else {
      if (has(O, HIDDEN) && O[HIDDEN][key]) O[HIDDEN][key] = false;
      Attributes = objectCreate(Attributes, { enumerable: createPropertyDescriptor(0, false) });
    } return setSymbolDescriptor(O, key, Attributes);
  } return nativeDefineProperty(O, key, Attributes);
};

var $defineProperties = function defineProperties(O, Properties) {
  anObject(O);
  var properties = toIndexedObject(Properties);
  var keys = objectKeys(properties).concat($getOwnPropertySymbols(properties));
  $forEach(keys, function (key) {
    if (!descriptors || $propertyIsEnumerable$1.call(properties, key)) $defineProperty$1(O, key, properties[key]);
  });
  return O;
};

var $create = function create(O, Properties) {
  return Properties === undefined ? objectCreate(O) : $defineProperties(objectCreate(O), Properties);
};

var $propertyIsEnumerable$1 = function propertyIsEnumerable(V) {
  var P = toPropertyKey(V);
  var enumerable = nativePropertyIsEnumerable.call(this, P);
  if (this === ObjectPrototype && has(AllSymbols, P) && !has(ObjectPrototypeSymbols, P)) return false;
  return enumerable || !has(this, P) || !has(AllSymbols, P) || has(this, HIDDEN) && this[HIDDEN][P] ? enumerable : true;
};

var $getOwnPropertyDescriptor$1 = function getOwnPropertyDescriptor(O, P) {
  var it = toIndexedObject(O);
  var key = toPropertyKey(P);
  if (it === ObjectPrototype && has(AllSymbols, key) && !has(ObjectPrototypeSymbols, key)) return;
  var descriptor = nativeGetOwnPropertyDescriptor(it, key);
  if (descriptor && has(AllSymbols, key) && !(has(it, HIDDEN) && it[HIDDEN][key])) {
    descriptor.enumerable = true;
  }
  return descriptor;
};

var $getOwnPropertyNames$1 = function getOwnPropertyNames(O) {
  var names = nativeGetOwnPropertyNames(toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (!has(AllSymbols, key) && !has(hiddenKeys, key)) result.push(key);
  });
  return result;
};

var $getOwnPropertySymbols = function getOwnPropertySymbols(O) {
  var IS_OBJECT_PROTOTYPE = O === ObjectPrototype;
  var names = nativeGetOwnPropertyNames(IS_OBJECT_PROTOTYPE ? ObjectPrototypeSymbols : toIndexedObject(O));
  var result = [];
  $forEach(names, function (key) {
    if (has(AllSymbols, key) && (!IS_OBJECT_PROTOTYPE || has(ObjectPrototype, key))) {
      result.push(AllSymbols[key]);
    }
  });
  return result;
};

// `Symbol` constructor
// https://tc39.es/ecma262/#sec-symbol-constructor
if (!nativeSymbol) {
  $Symbol = function Symbol() {
    if (this instanceof $Symbol) throw TypeError('Symbol is not a constructor');
    var description = !arguments.length || arguments[0] === undefined ? undefined : toString_1(arguments[0]);
    var tag = uid(description);
    var setter = function (value) {
      if (this === ObjectPrototype) setter.call(ObjectPrototypeSymbols, value);
      if (has(this, HIDDEN) && has(this[HIDDEN], tag)) this[HIDDEN][tag] = false;
      setSymbolDescriptor(this, tag, createPropertyDescriptor(1, value));
    };
    if (descriptors && USE_SETTER) setSymbolDescriptor(ObjectPrototype, tag, { configurable: true, set: setter });
    return wrap(tag, description);
  };

  redefine($Symbol[PROTOTYPE$1], 'toString', function toString() {
    return getInternalState$1(this).tag;
  });

  redefine($Symbol, 'withoutSetter', function (description) {
    return wrap(uid(description), description);
  });

  objectPropertyIsEnumerable.f = $propertyIsEnumerable$1;
  objectDefineProperty.f = $defineProperty$1;
  objectGetOwnPropertyDescriptor.f = $getOwnPropertyDescriptor$1;
  objectGetOwnPropertyNames.f = objectGetOwnPropertyNamesExternal.f = $getOwnPropertyNames$1;
  objectGetOwnPropertySymbols.f = $getOwnPropertySymbols;

  wellKnownSymbolWrapped.f = function (name) {
    return wrap(wellKnownSymbol(name), name);
  };

  if (descriptors) {
    // https://github.com/tc39/proposal-Symbol-description
    nativeDefineProperty($Symbol[PROTOTYPE$1], 'description', {
      configurable: true,
      get: function description() {
        return getInternalState$1(this).description;
      }
    });
    {
      redefine(ObjectPrototype, 'propertyIsEnumerable', $propertyIsEnumerable$1, { unsafe: true });
    }
  }
}

_export({ global: true, wrap: true, forced: !nativeSymbol, sham: !nativeSymbol }, {
  Symbol: $Symbol
});

$forEach(objectKeys(WellKnownSymbolsStore$1), function (name) {
  defineWellKnownSymbol(name);
});

_export({ target: SYMBOL, stat: true, forced: !nativeSymbol }, {
  // `Symbol.for` method
  // https://tc39.es/ecma262/#sec-symbol.for
  'for': function (key) {
    var string = toString_1(key);
    if (has(StringToSymbolRegistry, string)) return StringToSymbolRegistry[string];
    var symbol = $Symbol(string);
    StringToSymbolRegistry[string] = symbol;
    SymbolToStringRegistry[symbol] = string;
    return symbol;
  },
  // `Symbol.keyFor` method
  // https://tc39.es/ecma262/#sec-symbol.keyfor
  keyFor: function keyFor(sym) {
    if (!isSymbol(sym)) throw TypeError(sym + ' is not a symbol');
    if (has(SymbolToStringRegistry, sym)) return SymbolToStringRegistry[sym];
  },
  useSetter: function () { USE_SETTER = true; },
  useSimple: function () { USE_SETTER = false; }
});

_export({ target: 'Object', stat: true, forced: !nativeSymbol, sham: !descriptors }, {
  // `Object.create` method
  // https://tc39.es/ecma262/#sec-object.create
  create: $create,
  // `Object.defineProperty` method
  // https://tc39.es/ecma262/#sec-object.defineproperty
  defineProperty: $defineProperty$1,
  // `Object.defineProperties` method
  // https://tc39.es/ecma262/#sec-object.defineproperties
  defineProperties: $defineProperties,
  // `Object.getOwnPropertyDescriptor` method
  // https://tc39.es/ecma262/#sec-object.getownpropertydescriptors
  getOwnPropertyDescriptor: $getOwnPropertyDescriptor$1
});

_export({ target: 'Object', stat: true, forced: !nativeSymbol }, {
  // `Object.getOwnPropertyNames` method
  // https://tc39.es/ecma262/#sec-object.getownpropertynames
  getOwnPropertyNames: $getOwnPropertyNames$1,
  // `Object.getOwnPropertySymbols` method
  // https://tc39.es/ecma262/#sec-object.getownpropertysymbols
  getOwnPropertySymbols: $getOwnPropertySymbols
});

// Chrome 38 and 39 `Object.getOwnPropertySymbols` fails on primitives
// https://bugs.chromium.org/p/v8/issues/detail?id=3443
_export({ target: 'Object', stat: true, forced: fails(function () { objectGetOwnPropertySymbols.f(1); }) }, {
  getOwnPropertySymbols: function getOwnPropertySymbols(it) {
    return objectGetOwnPropertySymbols.f(toObject(it));
  }
});

// `JSON.stringify` method behavior with symbols
// https://tc39.es/ecma262/#sec-json.stringify
if ($stringify) {
  var FORCED_JSON_STRINGIFY = !nativeSymbol || fails(function () {
    var symbol = $Symbol();
    // MS Edge converts symbol values to JSON as {}
    return $stringify([symbol]) != '[null]'
      // WebKit converts symbol values to JSON as null
      || $stringify({ a: symbol }) != '{}'
      // V8 throws on boxed symbols
      || $stringify(Object(symbol)) != '{}';
  });

  _export({ target: 'JSON', stat: true, forced: FORCED_JSON_STRINGIFY }, {
    // eslint-disable-next-line no-unused-vars -- required for `.length`
    stringify: function stringify(it, replacer, space) {
      var args = [it];
      var index = 1;
      var $replacer;
      while (arguments.length > index) args.push(arguments[index++]);
      $replacer = replacer;
      if (!isObject(replacer) && it === undefined || isSymbol(it)) return; // IE8 returns string on undefined
      if (!isArray(replacer)) replacer = function (key, value) {
        if (typeof $replacer == 'function') value = $replacer.call(this, key, value);
        if (!isSymbol(value)) return value;
      };
      args[1] = replacer;
      return $stringify.apply(null, args);
    }
  });
}

// `Symbol.prototype[@@toPrimitive]` method
// https://tc39.es/ecma262/#sec-symbol.prototype-@@toprimitive
if (!$Symbol[PROTOTYPE$1][TO_PRIMITIVE$1]) {
  createNonEnumerableProperty($Symbol[PROTOTYPE$1], TO_PRIMITIVE$1, $Symbol[PROTOTYPE$1].valueOf);
}
// `Symbol.prototype[@@toStringTag]` property
// https://tc39.es/ecma262/#sec-symbol.prototype-@@tostringtag
setToStringTag($Symbol, SYMBOL);

hiddenKeys[HIDDEN] = true;

var SPECIES$4 = wellKnownSymbol('species');

var arrayMethodHasSpeciesSupport = function (METHOD_NAME) {
  // We can't use this feature detection in V8 since it causes
  // deoptimization and serious performance degradation
  // https://github.com/zloirock/core-js/issues/677
  return engineV8Version >= 51 || !fails(function () {
    var array = [];
    var constructor = array.constructor = {};
    constructor[SPECIES$4] = function () {
      return { foo: 1 };
    };
    return array[METHOD_NAME](Boolean).foo !== 1;
  });
};

var $filter = arrayIteration.filter;


var HAS_SPECIES_SUPPORT = arrayMethodHasSpeciesSupport('filter');

// `Array.prototype.filter` method
// https://tc39.es/ecma262/#sec-array.prototype.filter
// with adding support of @@species
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT }, {
  filter: function filter(callbackfn /* , thisArg */) {
    return $filter(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
  }
});

var nativeGetOwnPropertyDescriptor$1 = objectGetOwnPropertyDescriptor.f;


var FAILS_ON_PRIMITIVES$1 = fails(function () { nativeGetOwnPropertyDescriptor$1(1); });
var FORCED$1 = !descriptors || FAILS_ON_PRIMITIVES$1;

// `Object.getOwnPropertyDescriptor` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptor
_export({ target: 'Object', stat: true, forced: FORCED$1, sham: !descriptors }, {
  getOwnPropertyDescriptor: function getOwnPropertyDescriptor(it, key) {
    return nativeGetOwnPropertyDescriptor$1(toIndexedObject(it), key);
  }
});

// iterable DOM collections
// flag - `iterable` interface - 'entries', 'keys', 'values', 'forEach' methods
var domIterables = {
  CSSRuleList: 0,
  CSSStyleDeclaration: 0,
  CSSValueList: 0,
  ClientRectList: 0,
  DOMRectList: 0,
  DOMStringList: 0,
  DOMTokenList: 1,
  DataTransferItemList: 0,
  FileList: 0,
  HTMLAllCollection: 0,
  HTMLCollection: 0,
  HTMLFormElement: 0,
  HTMLSelectElement: 0,
  MediaList: 0,
  MimeTypeArray: 0,
  NamedNodeMap: 0,
  NodeList: 1,
  PaintRequestList: 0,
  Plugin: 0,
  PluginArray: 0,
  SVGLengthList: 0,
  SVGNumberList: 0,
  SVGPathSegList: 0,
  SVGPointList: 0,
  SVGStringList: 0,
  SVGTransformList: 0,
  SourceBufferList: 0,
  StyleSheetList: 0,
  TextTrackCueList: 0,
  TextTrackList: 0,
  TouchList: 0
};

var arrayMethodIsStrict = function (METHOD_NAME, argument) {
  var method = [][METHOD_NAME];
  return !!method && fails(function () {
    // eslint-disable-next-line no-useless-call,no-throw-literal -- required for testing
    method.call(null, argument || function () { throw 1; }, 1);
  });
};

var $forEach$1 = arrayIteration.forEach;


var STRICT_METHOD = arrayMethodIsStrict('forEach');

// `Array.prototype.forEach` method implementation
// https://tc39.es/ecma262/#sec-array.prototype.foreach
var arrayForEach = !STRICT_METHOD ? function forEach(callbackfn /* , thisArg */) {
  return $forEach$1(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
// eslint-disable-next-line es/no-array-prototype-foreach -- safe
} : [].forEach;

for (var COLLECTION_NAME in domIterables) {
  var Collection = global_1[COLLECTION_NAME];
  var CollectionPrototype = Collection && Collection.prototype;
  // some Chrome versions have non-configurable methods on DOMTokenList
  if (CollectionPrototype && CollectionPrototype.forEach !== arrayForEach) try {
    createNonEnumerableProperty(CollectionPrototype, 'forEach', arrayForEach);
  } catch (error) {
    CollectionPrototype.forEach = arrayForEach;
  }
}

var createProperty = function (object, key, value) {
  var propertyKey = toPropertyKey(key);
  if (propertyKey in object) objectDefineProperty.f(object, propertyKey, createPropertyDescriptor(0, value));
  else object[propertyKey] = value;
};

// `Object.getOwnPropertyDescriptors` method
// https://tc39.es/ecma262/#sec-object.getownpropertydescriptors
_export({ target: 'Object', stat: true, sham: !descriptors }, {
  getOwnPropertyDescriptors: function getOwnPropertyDescriptors(object) {
    var O = toIndexedObject(object);
    var getOwnPropertyDescriptor = objectGetOwnPropertyDescriptor.f;
    var keys = ownKeys(O);
    var result = {};
    var index = 0;
    var key, descriptor;
    while (keys.length > index) {
      descriptor = getOwnPropertyDescriptor(O, key = keys[index++]);
      if (descriptor !== undefined) createProperty(result, key, descriptor);
    }
    return result;
  }
});

var HAS_SPECIES_SUPPORT$1 = arrayMethodHasSpeciesSupport('slice');

var SPECIES$5 = wellKnownSymbol('species');
var nativeSlice = [].slice;
var max$1 = Math.max;

// `Array.prototype.slice` method
// https://tc39.es/ecma262/#sec-array.prototype.slice
// fallback for not array-like ES3 strings and DOM objects
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT$1 }, {
  slice: function slice(start, end) {
    var O = toIndexedObject(this);
    var length = toLength(O.length);
    var k = toAbsoluteIndex(start, length);
    var fin = toAbsoluteIndex(end === undefined ? length : end, length);
    // inline `ArraySpeciesCreate` for usage native `Array#slice` where it's possible
    var Constructor, result, n;
    if (isArray(O)) {
      Constructor = O.constructor;
      // cross-realm fallback
      if (typeof Constructor == 'function' && (Constructor === Array || isArray(Constructor.prototype))) {
        Constructor = undefined;
      } else if (isObject(Constructor)) {
        Constructor = Constructor[SPECIES$5];
        if (Constructor === null) Constructor = undefined;
      }
      if (Constructor === Array || Constructor === undefined) {
        return nativeSlice.call(O, k, fin);
      }
    }
    result = new (Constructor === undefined ? Array : Constructor)(max$1(fin - k, 0));
    for (n = 0; k < fin; k++, n++) if (k in O) createProperty(result, n, O[k]);
    result.length = n;
    return result;
  }
});

var defineProperty$2 = objectDefineProperty.f;

var FunctionPrototype = Function.prototype;
var FunctionPrototypeToString = FunctionPrototype.toString;
var nameRE = /^\s*function ([^ (]*)/;
var NAME = 'name';

// Function instances `.name` property
// https://tc39.es/ecma262/#sec-function-instances-name
if (descriptors && !(NAME in FunctionPrototype)) {
  defineProperty$2(FunctionPrototype, NAME, {
    configurable: true,
    get: function () {
      try {
        return FunctionPrototypeToString.call(this).match(nameRE)[1];
      } catch (error) {
        return '';
      }
    }
  });
}

// `thisNumberValue` abstract operation
// https://tc39.es/ecma262/#sec-thisnumbervalue
var thisNumberValue = function (value) {
  if (typeof value != 'number' && classofRaw(value) != 'Number') {
    throw TypeError('Incorrect invocation');
  }
  return +value;
};

// `String.prototype.repeat` method implementation
// https://tc39.es/ecma262/#sec-string.prototype.repeat
var stringRepeat = function repeat(count) {
  var str = toString_1(requireObjectCoercible(this));
  var result = '';
  var n = toInteger(count);
  if (n < 0 || n == Infinity) throw RangeError('Wrong number of repetitions');
  for (;n > 0; (n >>>= 1) && (str += str)) if (n & 1) result += str;
  return result;
};

var nativeToFixed = 1.0.toFixed;
var floor$1 = Math.floor;

var pow = function (x, n, acc) {
  return n === 0 ? acc : n % 2 === 1 ? pow(x, n - 1, acc * x) : pow(x * x, n / 2, acc);
};

var log = function (x) {
  var n = 0;
  var x2 = x;
  while (x2 >= 4096) {
    n += 12;
    x2 /= 4096;
  }
  while (x2 >= 2) {
    n += 1;
    x2 /= 2;
  } return n;
};

var multiply = function (data, n, c) {
  var index = -1;
  var c2 = c;
  while (++index < 6) {
    c2 += n * data[index];
    data[index] = c2 % 1e7;
    c2 = floor$1(c2 / 1e7);
  }
};

var divide = function (data, n) {
  var index = 6;
  var c = 0;
  while (--index >= 0) {
    c += data[index];
    data[index] = floor$1(c / n);
    c = (c % n) * 1e7;
  }
};

var dataToString = function (data) {
  var index = 6;
  var s = '';
  while (--index >= 0) {
    if (s !== '' || index === 0 || data[index] !== 0) {
      var t = String(data[index]);
      s = s === '' ? t : s + stringRepeat.call('0', 7 - t.length) + t;
    }
  } return s;
};

var FORCED$2 = nativeToFixed && (
  0.00008.toFixed(3) !== '0.000' ||
  0.9.toFixed(0) !== '1' ||
  1.255.toFixed(2) !== '1.25' ||
  1000000000000000128.0.toFixed(0) !== '1000000000000000128'
) || !fails(function () {
  // V8 ~ Android 4.3-
  nativeToFixed.call({});
});

// `Number.prototype.toFixed` method
// https://tc39.es/ecma262/#sec-number.prototype.tofixed
_export({ target: 'Number', proto: true, forced: FORCED$2 }, {
  toFixed: function toFixed(fractionDigits) {
    var number = thisNumberValue(this);
    var fractDigits = toInteger(fractionDigits);
    var data = [0, 0, 0, 0, 0, 0];
    var sign = '';
    var result = '0';
    var e, z, j, k;

    if (fractDigits < 0 || fractDigits > 20) throw RangeError('Incorrect fraction digits');
    // eslint-disable-next-line no-self-compare -- NaN check
    if (number != number) return 'NaN';
    if (number <= -1e21 || number >= 1e21) return String(number);
    if (number < 0) {
      sign = '-';
      number = -number;
    }
    if (number > 1e-21) {
      e = log(number * pow(2, 69, 1)) - 69;
      z = e < 0 ? number * pow(2, -e, 1) : number / pow(2, e, 1);
      z *= 0x10000000000000;
      e = 52 - e;
      if (e > 0) {
        multiply(data, 0, z);
        j = fractDigits;
        while (j >= 7) {
          multiply(data, 1e7, 0);
          j -= 7;
        }
        multiply(data, pow(10, j, 1), 0);
        j = e - 1;
        while (j >= 23) {
          divide(data, 1 << 23);
          j -= 23;
        }
        divide(data, 1 << j);
        multiply(data, 1, 1);
        divide(data, 2);
        result = dataToString(data);
      } else {
        multiply(data, 0, z);
        multiply(data, 1 << -e, 0);
        result = dataToString(data) + stringRepeat.call('0', fractDigits);
      }
    }
    if (fractDigits > 0) {
      k = result.length;
      result = sign + (k <= fractDigits
        ? '0.' + stringRepeat.call('0', fractDigits - k) + result
        : result.slice(0, k - fractDigits) + '.' + result.slice(k - fractDigits));
    } else {
      result = sign + result;
    } return result;
  }
});

// `RegExp.prototype.flags` getter implementation
// https://tc39.es/ecma262/#sec-get-regexp.prototype.flags
var regexpFlags = function () {
  var that = anObject(this);
  var result = '';
  if (that.global) result += 'g';
  if (that.ignoreCase) result += 'i';
  if (that.multiline) result += 'm';
  if (that.dotAll) result += 's';
  if (that.unicode) result += 'u';
  if (that.sticky) result += 'y';
  return result;
};

// babel-minify transpiles RegExp('a', 'y') -> /a/y and it causes SyntaxError,
var RE = function (s, f) {
  return RegExp(s, f);
};

var UNSUPPORTED_Y = fails(function () {
  var re = RE('a', 'y');
  re.lastIndex = 2;
  return re.exec('abcd') != null;
});

var BROKEN_CARET = fails(function () {
  // https://bugzilla.mozilla.org/show_bug.cgi?id=773687
  var re = RE('^r', 'gy');
  re.lastIndex = 2;
  return re.exec('str') != null;
});

var regexpStickyHelpers = {
	UNSUPPORTED_Y: UNSUPPORTED_Y,
	BROKEN_CARET: BROKEN_CARET
};

var regexpUnsupportedDotAll = fails(function () {
  // babel-minify transpiles RegExp('.', 's') -> /./s and it causes SyntaxError
  var re = RegExp('.', (typeof '').charAt(0));
  return !(re.dotAll && re.exec('\n') && re.flags === 's');
});

var regexpUnsupportedNcg = fails(function () {
  // babel-minify transpiles RegExp('.', 'g') -> /./g and it causes SyntaxError
  var re = RegExp('(?<a>b)', (typeof '').charAt(5));
  return re.exec('b').groups.a !== 'b' ||
    'b'.replace(re, '$<a>c') !== 'bc';
});

/* eslint-disable regexp/no-assertion-capturing-group, regexp/no-empty-group, regexp/no-lazy-ends -- testing */
/* eslint-disable regexp/no-useless-quantifier -- testing */





var getInternalState$2 = internalState.get;



var nativeExec = RegExp.prototype.exec;
var nativeReplace = shared('native-string-replace', String.prototype.replace);

var patchedExec = nativeExec;

var UPDATES_LAST_INDEX_WRONG = (function () {
  var re1 = /a/;
  var re2 = /b*/g;
  nativeExec.call(re1, 'a');
  nativeExec.call(re2, 'a');
  return re1.lastIndex !== 0 || re2.lastIndex !== 0;
})();

var UNSUPPORTED_Y$1 = regexpStickyHelpers.UNSUPPORTED_Y || regexpStickyHelpers.BROKEN_CARET;

// nonparticipating capturing group, copied from es5-shim's String#split patch.
var NPCG_INCLUDED = /()??/.exec('')[1] !== undefined;

var PATCH = UPDATES_LAST_INDEX_WRONG || NPCG_INCLUDED || UNSUPPORTED_Y$1 || regexpUnsupportedDotAll || regexpUnsupportedNcg;

if (PATCH) {
  // eslint-disable-next-line max-statements -- TODO
  patchedExec = function exec(string) {
    var re = this;
    var state = getInternalState$2(re);
    var str = toString_1(string);
    var raw = state.raw;
    var result, reCopy, lastIndex, match, i, object, group;

    if (raw) {
      raw.lastIndex = re.lastIndex;
      result = patchedExec.call(raw, str);
      re.lastIndex = raw.lastIndex;
      return result;
    }

    var groups = state.groups;
    var sticky = UNSUPPORTED_Y$1 && re.sticky;
    var flags = regexpFlags.call(re);
    var source = re.source;
    var charsAdded = 0;
    var strCopy = str;

    if (sticky) {
      flags = flags.replace('y', '');
      if (flags.indexOf('g') === -1) {
        flags += 'g';
      }

      strCopy = str.slice(re.lastIndex);
      // Support anchored sticky behavior.
      if (re.lastIndex > 0 && (!re.multiline || re.multiline && str.charAt(re.lastIndex - 1) !== '\n')) {
        source = '(?: ' + source + ')';
        strCopy = ' ' + strCopy;
        charsAdded++;
      }
      // ^(? + rx + ) is needed, in combination with some str slicing, to
      // simulate the 'y' flag.
      reCopy = new RegExp('^(?:' + source + ')', flags);
    }

    if (NPCG_INCLUDED) {
      reCopy = new RegExp('^' + source + '$(?!\\s)', flags);
    }
    if (UPDATES_LAST_INDEX_WRONG) lastIndex = re.lastIndex;

    match = nativeExec.call(sticky ? reCopy : re, strCopy);

    if (sticky) {
      if (match) {
        match.input = match.input.slice(charsAdded);
        match[0] = match[0].slice(charsAdded);
        match.index = re.lastIndex;
        re.lastIndex += match[0].length;
      } else re.lastIndex = 0;
    } else if (UPDATES_LAST_INDEX_WRONG && match) {
      re.lastIndex = re.global ? match.index + match[0].length : lastIndex;
    }
    if (NPCG_INCLUDED && match && match.length > 1) {
      // Fix browsers whose `exec` methods don't consistently return `undefined`
      // for NPCG, like IE8. NOTE: This doesn' work for /(.?)?/
      nativeReplace.call(match[0], reCopy, function () {
        for (i = 1; i < arguments.length - 2; i++) {
          if (arguments[i] === undefined) match[i] = undefined;
        }
      });
    }

    if (match && groups) {
      match.groups = object = objectCreate(null);
      for (i = 0; i < groups.length; i++) {
        group = groups[i];
        object[group[0]] = match[group[1]];
      }
    }

    return match;
  };
}

var regexpExec = patchedExec;

// `RegExp.prototype.exec` method
// https://tc39.es/ecma262/#sec-regexp.prototype.exec
_export({ target: 'RegExp', proto: true, forced: /./.exec !== regexpExec }, {
  exec: regexpExec
});

// TODO: Remove from `core-js@4` since it's moved to entry points







var SPECIES$6 = wellKnownSymbol('species');
var RegExpPrototype = RegExp.prototype;

var fixRegexpWellKnownSymbolLogic = function (KEY, exec, FORCED, SHAM) {
  var SYMBOL = wellKnownSymbol(KEY);

  var DELEGATES_TO_SYMBOL = !fails(function () {
    // String methods call symbol-named RegEp methods
    var O = {};
    O[SYMBOL] = function () { return 7; };
    return ''[KEY](O) != 7;
  });

  var DELEGATES_TO_EXEC = DELEGATES_TO_SYMBOL && !fails(function () {
    // Symbol-named RegExp methods call .exec
    var execCalled = false;
    var re = /a/;

    if (KEY === 'split') {
      // We can't use real regex here since it causes deoptimization
      // and serious performance degradation in V8
      // https://github.com/zloirock/core-js/issues/306
      re = {};
      // RegExp[@@split] doesn't call the regex's exec method, but first creates
      // a new one. We need to return the patched regex when creating the new one.
      re.constructor = {};
      re.constructor[SPECIES$6] = function () { return re; };
      re.flags = '';
      re[SYMBOL] = /./[SYMBOL];
    }

    re.exec = function () { execCalled = true; return null; };

    re[SYMBOL]('');
    return !execCalled;
  });

  if (
    !DELEGATES_TO_SYMBOL ||
    !DELEGATES_TO_EXEC ||
    FORCED
  ) {
    var nativeRegExpMethod = /./[SYMBOL];
    var methods = exec(SYMBOL, ''[KEY], function (nativeMethod, regexp, str, arg2, forceStringMethod) {
      var $exec = regexp.exec;
      if ($exec === regexpExec || $exec === RegExpPrototype.exec) {
        if (DELEGATES_TO_SYMBOL && !forceStringMethod) {
          // The native String method already delegates to @@method (this
          // polyfilled function), leasing to infinite recursion.
          // We avoid it by directly calling the native @@method method.
          return { done: true, value: nativeRegExpMethod.call(regexp, str, arg2) };
        }
        return { done: true, value: nativeMethod.call(str, regexp, arg2) };
      }
      return { done: false };
    });

    redefine(String.prototype, KEY, methods[0]);
    redefine(RegExpPrototype, SYMBOL, methods[1]);
  }

  if (SHAM) createNonEnumerableProperty(RegExpPrototype[SYMBOL], 'sham', true);
};

var MATCH = wellKnownSymbol('match');

// `IsRegExp` abstract operation
// https://tc39.es/ecma262/#sec-isregexp
var isRegexp = function (it) {
  var isRegExp;
  return isObject(it) && ((isRegExp = it[MATCH]) !== undefined ? !!isRegExp : classofRaw(it) == 'RegExp');
};

// `String.prototype.codePointAt` methods implementation
var createMethod$2 = function (CONVERT_TO_STRING) {
  return function ($this, pos) {
    var S = toString_1(requireObjectCoercible($this));
    var position = toInteger(pos);
    var size = S.length;
    var first, second;
    if (position < 0 || position >= size) return CONVERT_TO_STRING ? '' : undefined;
    first = S.charCodeAt(position);
    return first < 0xD800 || first > 0xDBFF || position + 1 === size
      || (second = S.charCodeAt(position + 1)) < 0xDC00 || second > 0xDFFF
        ? CONVERT_TO_STRING ? S.charAt(position) : first
        : CONVERT_TO_STRING ? S.slice(position, position + 2) : (first - 0xD800 << 10) + (second - 0xDC00) + 0x10000;
  };
};

var stringMultibyte = {
  // `String.prototype.codePointAt` method
  // https://tc39.es/ecma262/#sec-string.prototype.codepointat
  codeAt: createMethod$2(false),
  // `String.prototype.at` method
  // https://github.com/mathiasbynens/String.prototype.at
  charAt: createMethod$2(true)
};

var charAt = stringMultibyte.charAt;

// `AdvanceStringIndex` abstract operation
// https://tc39.es/ecma262/#sec-advancestringindex
var advanceStringIndex = function (S, index, unicode) {
  return index + (unicode ? charAt(S, index).length : 1);
};

// `RegExpExec` abstract operation
// https://tc39.es/ecma262/#sec-regexpexec
var regexpExecAbstract = function (R, S) {
  var exec = R.exec;
  if (typeof exec === 'function') {
    var result = exec.call(R, S);
    if (typeof result !== 'object') {
      throw TypeError('RegExp exec method returned something other than an Object or null');
    }
    return result;
  }

  if (classofRaw(R) !== 'RegExp') {
    throw TypeError('RegExp#exec called on incompatible receiver');
  }

  return regexpExec.call(R, S);
};

var UNSUPPORTED_Y$2 = regexpStickyHelpers.UNSUPPORTED_Y;
var arrayPush = [].push;
var min$2 = Math.min;
var MAX_UINT32 = 0xFFFFFFFF;

// Chrome 51 has a buggy "split" implementation when RegExp#exec !== nativeExec
// Weex JS has frozen built-in prototypes, so use try / catch wrapper
var SPLIT_WORKS_WITH_OVERWRITTEN_EXEC = !fails(function () {
  // eslint-disable-next-line regexp/no-empty-group -- required for testing
  var re = /(?:)/;
  var originalExec = re.exec;
  re.exec = function () { return originalExec.apply(this, arguments); };
  var result = 'ab'.split(re);
  return result.length !== 2 || result[0] !== 'a' || result[1] !== 'b';
});

// @@split logic
fixRegexpWellKnownSymbolLogic('split', function (SPLIT, nativeSplit, maybeCallNative) {
  var internalSplit;
  if (
    'abbc'.split(/(b)*/)[1] == 'c' ||
    // eslint-disable-next-line regexp/no-empty-group -- required for testing
    'test'.split(/(?:)/, -1).length != 4 ||
    'ab'.split(/(?:ab)*/).length != 2 ||
    '.'.split(/(.?)(.?)/).length != 4 ||
    // eslint-disable-next-line regexp/no-assertion-capturing-group, regexp/no-empty-group -- required for testing
    '.'.split(/()()/).length > 1 ||
    ''.split(/.?/).length
  ) {
    // based on es5-shim implementation, need to rework it
    internalSplit = function (separator, limit) {
      var string = toString_1(requireObjectCoercible(this));
      var lim = limit === undefined ? MAX_UINT32 : limit >>> 0;
      if (lim === 0) return [];
      if (separator === undefined) return [string];
      // If `separator` is not a regex, use native split
      if (!isRegexp(separator)) {
        return nativeSplit.call(string, separator, lim);
      }
      var output = [];
      var flags = (separator.ignoreCase ? 'i' : '') +
                  (separator.multiline ? 'm' : '') +
                  (separator.unicode ? 'u' : '') +
                  (separator.sticky ? 'y' : '');
      var lastLastIndex = 0;
      // Make `global` and avoid `lastIndex` issues by working with a copy
      var separatorCopy = new RegExp(separator.source, flags + 'g');
      var match, lastIndex, lastLength;
      while (match = regexpExec.call(separatorCopy, string)) {
        lastIndex = separatorCopy.lastIndex;
        if (lastIndex > lastLastIndex) {
          output.push(string.slice(lastLastIndex, match.index));
          if (match.length > 1 && match.index < string.length) arrayPush.apply(output, match.slice(1));
          lastLength = match[0].length;
          lastLastIndex = lastIndex;
          if (output.length >= lim) break;
        }
        if (separatorCopy.lastIndex === match.index) separatorCopy.lastIndex++; // Avoid an infinite loop
      }
      if (lastLastIndex === string.length) {
        if (lastLength || !separatorCopy.test('')) output.push('');
      } else output.push(string.slice(lastLastIndex));
      return output.length > lim ? output.slice(0, lim) : output;
    };
  // Chakra, V8
  } else if ('0'.split(undefined, 0).length) {
    internalSplit = function (separator, limit) {
      return separator === undefined && limit === 0 ? [] : nativeSplit.call(this, separator, limit);
    };
  } else internalSplit = nativeSplit;

  return [
    // `String.prototype.split` method
    // https://tc39.es/ecma262/#sec-string.prototype.split
    function split(separator, limit) {
      var O = requireObjectCoercible(this);
      var splitter = separator == undefined ? undefined : separator[SPLIT];
      return splitter !== undefined
        ? splitter.call(separator, O, limit)
        : internalSplit.call(toString_1(O), separator, limit);
    },
    // `RegExp.prototype[@@split]` method
    // https://tc39.es/ecma262/#sec-regexp.prototype-@@split
    //
    // NOTE: This cannot be properly polyfilled in engines that don't support
    // the 'y' flag.
    function (string, limit) {
      var rx = anObject(this);
      var S = toString_1(string);
      var res = maybeCallNative(internalSplit, rx, S, limit, internalSplit !== nativeSplit);

      if (res.done) return res.value;

      var C = speciesConstructor(rx, RegExp);

      var unicodeMatching = rx.unicode;
      var flags = (rx.ignoreCase ? 'i' : '') +
                  (rx.multiline ? 'm' : '') +
                  (rx.unicode ? 'u' : '') +
                  (UNSUPPORTED_Y$2 ? 'g' : 'y');

      // ^(? + rx + ) is needed, in combination with some S slicing, to
      // simulate the 'y' flag.
      var splitter = new C(UNSUPPORTED_Y$2 ? '^(?:' + rx.source + ')' : rx, flags);
      var lim = limit === undefined ? MAX_UINT32 : limit >>> 0;
      if (lim === 0) return [];
      if (S.length === 0) return regexpExecAbstract(splitter, S) === null ? [S] : [];
      var p = 0;
      var q = 0;
      var A = [];
      while (q < S.length) {
        splitter.lastIndex = UNSUPPORTED_Y$2 ? 0 : q;
        var z = regexpExecAbstract(splitter, UNSUPPORTED_Y$2 ? S.slice(q) : S);
        var e;
        if (
          z === null ||
          (e = min$2(toLength(splitter.lastIndex + (UNSUPPORTED_Y$2 ? q : 0)), S.length)) === p
        ) {
          q = advanceStringIndex(S, q, unicodeMatching);
        } else {
          A.push(S.slice(p, q));
          if (A.length === lim) return A;
          for (var i = 1; i <= z.length - 1; i++) {
            A.push(z[i]);
            if (A.length === lim) return A;
          }
          q = p = e;
        }
      }
      A.push(S.slice(p));
      return A;
    }
  ];
}, !SPLIT_WORKS_WITH_OVERWRITTEN_EXEC, UNSUPPORTED_Y$2);

var TO_STRING = 'toString';
var RegExpPrototype$1 = RegExp.prototype;
var nativeToString = RegExpPrototype$1[TO_STRING];

var NOT_GENERIC = fails(function () { return nativeToString.call({ source: 'a', flags: 'b' }) != '/a/b'; });
// FF44- RegExp#toString has a wrong name
var INCORRECT_NAME = nativeToString.name != TO_STRING;

// `RegExp.prototype.toString` method
// https://tc39.es/ecma262/#sec-regexp.prototype.tostring
if (NOT_GENERIC || INCORRECT_NAME) {
  redefine(RegExp.prototype, TO_STRING, function toString() {
    var R = anObject(this);
    var p = toString_1(R.source);
    var rf = R.flags;
    var f = toString_1(rf === undefined && R instanceof RegExp && !('flags' in RegExpPrototype$1) ? regexpFlags.call(R) : rf);
    return '/' + p + '/' + f;
  }, { unsafe: true });
}

var IS_CONCAT_SPREADABLE = wellKnownSymbol('isConcatSpreadable');
var MAX_SAFE_INTEGER = 0x1FFFFFFFFFFFFF;
var MAXIMUM_ALLOWED_INDEX_EXCEEDED = 'Maximum allowed index exceeded';

// We can't use this feature detection in V8 since it causes
// deoptimization and serious performance degradation
// https://github.com/zloirock/core-js/issues/679
var IS_CONCAT_SPREADABLE_SUPPORT = engineV8Version >= 51 || !fails(function () {
  var array = [];
  array[IS_CONCAT_SPREADABLE] = false;
  return array.concat()[0] !== array;
});

var SPECIES_SUPPORT = arrayMethodHasSpeciesSupport('concat');

var isConcatSpreadable = function (O) {
  if (!isObject(O)) return false;
  var spreadable = O[IS_CONCAT_SPREADABLE];
  return spreadable !== undefined ? !!spreadable : isArray(O);
};

var FORCED$3 = !IS_CONCAT_SPREADABLE_SUPPORT || !SPECIES_SUPPORT;

// `Array.prototype.concat` method
// https://tc39.es/ecma262/#sec-array.prototype.concat
// with adding support of @@isConcatSpreadable and @@species
_export({ target: 'Array', proto: true, forced: FORCED$3 }, {
  // eslint-disable-next-line no-unused-vars -- required for `.length`
  concat: function concat(arg) {
    var O = toObject(this);
    var A = arraySpeciesCreate(O, 0);
    var n = 0;
    var i, k, length, len, E;
    for (i = -1, length = arguments.length; i < length; i++) {
      E = i === -1 ? O : arguments[i];
      if (isConcatSpreadable(E)) {
        len = toLength(E.length);
        if (n + len > MAX_SAFE_INTEGER) throw TypeError(MAXIMUM_ALLOWED_INDEX_EXCEEDED);
        for (k = 0; k < len; k++, n++) if (k in E) createProperty(A, n, E[k]);
      } else {
        if (n >= MAX_SAFE_INTEGER) throw TypeError(MAXIMUM_ALLOWED_INDEX_EXCEEDED);
        createProperty(A, n++, E);
      }
    }
    A.length = n;
    return A;
  }
});

var HAS_SPECIES_SUPPORT$2 = arrayMethodHasSpeciesSupport('splice');

var max$2 = Math.max;
var min$3 = Math.min;
var MAX_SAFE_INTEGER$1 = 0x1FFFFFFFFFFFFF;
var MAXIMUM_ALLOWED_LENGTH_EXCEEDED = 'Maximum allowed length exceeded';

// `Array.prototype.splice` method
// https://tc39.es/ecma262/#sec-array.prototype.splice
// with adding support of @@species
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT$2 }, {
  splice: function splice(start, deleteCount /* , ...items */) {
    var O = toObject(this);
    var len = toLength(O.length);
    var actualStart = toAbsoluteIndex(start, len);
    var argumentsLength = arguments.length;
    var insertCount, actualDeleteCount, A, k, from, to;
    if (argumentsLength === 0) {
      insertCount = actualDeleteCount = 0;
    } else if (argumentsLength === 1) {
      insertCount = 0;
      actualDeleteCount = len - actualStart;
    } else {
      insertCount = argumentsLength - 2;
      actualDeleteCount = min$3(max$2(toInteger(deleteCount), 0), len - actualStart);
    }
    if (len + insertCount - actualDeleteCount > MAX_SAFE_INTEGER$1) {
      throw TypeError(MAXIMUM_ALLOWED_LENGTH_EXCEEDED);
    }
    A = arraySpeciesCreate(O, actualDeleteCount);
    for (k = 0; k < actualDeleteCount; k++) {
      from = actualStart + k;
      if (from in O) createProperty(A, k, O[from]);
    }
    A.length = actualDeleteCount;
    if (insertCount < actualDeleteCount) {
      for (k = actualStart; k < len - actualDeleteCount; k++) {
        from = k + actualDeleteCount;
        to = k + insertCount;
        if (from in O) O[to] = O[from];
        else delete O[to];
      }
      for (k = len; k > len - actualDeleteCount + insertCount; k--) delete O[k - 1];
    } else if (insertCount > actualDeleteCount) {
      for (k = len - actualDeleteCount; k > actualStart; k--) {
        from = k + actualDeleteCount - 1;
        to = k + insertCount - 1;
        if (from in O) O[to] = O[from];
        else delete O[to];
      }
    }
    for (k = 0; k < insertCount; k++) {
      O[k + actualStart] = arguments[k + 2];
    }
    O.length = len - actualDeleteCount + insertCount;
    return A;
  }
});

var UNSCOPABLES = wellKnownSymbol('unscopables');
var ArrayPrototype$1 = Array.prototype;

// Array.prototype[@@unscopables]
// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
if (ArrayPrototype$1[UNSCOPABLES] == undefined) {
  objectDefineProperty.f(ArrayPrototype$1, UNSCOPABLES, {
    configurable: true,
    value: objectCreate(null)
  });
}

// add a key to Array.prototype[@@unscopables]
var addToUnscopables = function (key) {
  ArrayPrototype$1[UNSCOPABLES][key] = true;
};

var $includes = arrayIncludes.includes;


// `Array.prototype.includes` method
// https://tc39.es/ecma262/#sec-array.prototype.includes
_export({ target: 'Array', proto: true }, {
  includes: function includes(el /* , fromIndex = 0 */) {
    return $includes(this, el, arguments.length > 1 ? arguments[1] : undefined);
  }
});

// https://tc39.es/ecma262/#sec-array.prototype-@@unscopables
addToUnscopables('includes');

var notARegexp = function (it) {
  if (isRegexp(it)) {
    throw TypeError("The method doesn't accept regular expressions");
  } return it;
};

var MATCH$1 = wellKnownSymbol('match');

var correctIsRegexpLogic = function (METHOD_NAME) {
  var regexp = /./;
  try {
    '/./'[METHOD_NAME](regexp);
  } catch (error1) {
    try {
      regexp[MATCH$1] = false;
      return '/./'[METHOD_NAME](regexp);
    } catch (error2) { /* empty */ }
  } return false;
};

// `String.prototype.includes` method
// https://tc39.es/ecma262/#sec-string.prototype.includes
_export({ target: 'String', proto: true, forced: !correctIsRegexpLogic('includes') }, {
  includes: function includes(searchString /* , position = 0 */) {
    return !!~toString_1(requireObjectCoercible(this))
      .indexOf(toString_1(notARegexp(searchString)), arguments.length > 1 ? arguments[1] : undefined);
  }
});

var $map = arrayIteration.map;


var HAS_SPECIES_SUPPORT$3 = arrayMethodHasSpeciesSupport('map');

// `Array.prototype.map` method
// https://tc39.es/ecma262/#sec-array.prototype.map
// with adding support of @@species
_export({ target: 'Array', proto: true, forced: !HAS_SPECIES_SUPPORT$3 }, {
  map: function map(callbackfn /* , thisArg */) {
    return $map(this, callbackfn, arguments.length > 1 ? arguments[1] : undefined);
  }
});

// `SameValue` abstract operation
// https://tc39.es/ecma262/#sec-samevalue
// eslint-disable-next-line es/no-object-is -- safe
var sameValue = Object.is || function is(x, y) {
  // eslint-disable-next-line no-self-compare -- NaN check
  return x === y ? x !== 0 || 1 / x === 1 / y : x != x && y != y;
};

// @@search logic
fixRegexpWellKnownSymbolLogic('search', function (SEARCH, nativeSearch, maybeCallNative) {
  return [
    // `String.prototype.search` method
    // https://tc39.es/ecma262/#sec-string.prototype.search
    function search(regexp) {
      var O = requireObjectCoercible(this);
      var searcher = regexp == undefined ? undefined : regexp[SEARCH];
      return searcher !== undefined ? searcher.call(regexp, O) : new RegExp(regexp)[SEARCH](toString_1(O));
    },
    // `RegExp.prototype[@@search]` method
    // https://tc39.es/ecma262/#sec-regexp.prototype-@@search
    function (string) {
      var rx = anObject(this);
      var S = toString_1(string);
      var res = maybeCallNative(nativeSearch, rx, S);

      if (res.done) return res.value;

      var previousLastIndex = rx.lastIndex;
      if (!sameValue(previousLastIndex, 0)) rx.lastIndex = 0;
      var result = regexpExecAbstract(rx, S);
      if (!sameValue(rx.lastIndex, previousLastIndex)) rx.lastIndex = previousLastIndex;
      return result === null ? -1 : result.index;
    }
  ];
});

/* eslint-disable es/no-array-prototype-indexof -- required for testing */

var $indexOf = arrayIncludes.indexOf;


var nativeIndexOf = [].indexOf;

var NEGATIVE_ZERO = !!nativeIndexOf && 1 / [1].indexOf(1, -0) < 0;
var STRICT_METHOD$1 = arrayMethodIsStrict('indexOf');

// `Array.prototype.indexOf` method
// https://tc39.es/ecma262/#sec-array.prototype.indexof
_export({ target: 'Array', proto: true, forced: NEGATIVE_ZERO || !STRICT_METHOD$1 }, {
  indexOf: function indexOf(searchElement /* , fromIndex = 0 */) {
    return NEGATIVE_ZERO
      // convert -0 to +0
      ? nativeIndexOf.apply(this, arguments) || 0
      : $indexOf(this, searchElement, arguments.length > 1 ? arguments[1] : undefined);
  }
});

(window["webpackJsonp"]=window["webpackJsonp"]||[]).push([["pos"],{

/***/"./node_modules/@stripe/stripe-js/dist/stripe.esm.js":




function node_modulesStripeStripeJsDistStripeEsmJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"loadStripe",function(){return loadStripe;});
var V3_URL='https://js.stripe.com/v3';
var V3_URL_REGEX=/^https:\/\/js\.stripe\.com\/v3\/?(\?.*)?$/;
var EXISTING_SCRIPT_MESSAGE='loadStripe.setLoadParameters was called but an existing Stripe.js script already exists in the document; existing script parameters will be used';
var findScript=function findScript(){
var scripts=document.querySelectorAll("script[src^=\"".concat(V3_URL,"\"]"));

for(var i=0;i<scripts.length;i++){
var script=scripts[i];

if(!V3_URL_REGEX.test(script.src)){
continue;
}

return script;
}

return null;
};

var injectScript=function injectScript(params){
var queryString=params&&!params.advancedFraudSignals?'?advancedFraudSignals=false':'';
var script=document.createElement('script');
script.src="".concat(V3_URL).concat(queryString);
var headOrBody=document.head||document.body;

if(!headOrBody){
throw new Error('Expected document.body not to be null. Stripe.js requires a <body> element.');
}

headOrBody.appendChild(script);
return script;
};

var registerWrapper=function registerWrapper(stripe,startTime){
if(!stripe||!stripe._registerWrapper){
return;
}

stripe._registerWrapper({
name:'stripe-js',
version:"1.16.0",
startTime:startTime});

};

var stripePromise=null;
var loadScript=function loadScript(params){
// Ensure that we only attempt to load Stripe.js at most once
if(stripePromise!==null){
return stripePromise;
}

stripePromise=new Promise(function(resolve,reject){
if(typeof window==='undefined'){
// Resolve to null when imported server side. This makes the module
// safe to import in an isomorphic code base.
resolve(null);
return;
}

if(window.Stripe&&params){
console.warn(EXISTING_SCRIPT_MESSAGE);
}

if(window.Stripe){
resolve(window.Stripe);
return;
}

try{
var script=findScript();

if(script&&params){
console.warn(EXISTING_SCRIPT_MESSAGE);
}else if(!script){
script=injectScript(params);
}

script.addEventListener('load',function(){
if(window.Stripe){
resolve(window.Stripe);
}else {
reject(new Error('Stripe.js not available'));
}
});
script.addEventListener('error',function(){
reject(new Error('Failed to load Stripe.js'));
});
}catch(error){
reject(error);
return;
}
});
return stripePromise;
};
var initStripe=function initStripe(maybeStripe,args,startTime){
if(maybeStripe===null){
return null;
}

var stripe=maybeStripe.apply(undefined,args);
registerWrapper(stripe,startTime);
return stripe;
};

// own script injection.

var stripePromise$1=Promise.resolve().then(function(){
return loadScript(null);
});
var loadCalled=false;
stripePromise$1["catch"](function(err){
if(!loadCalled){
console.warn(err);
}
});
var loadStripe=function loadStripe(){
for(var _len=arguments.length,args=new Array(_len),_key=0;_key<_len;_key++){
args[_key]=arguments[_key];
}

loadCalled=true;
var startTime=Date.now();
return stripePromise$1.then(function(maybeStripe){
return initStripe(maybeStripe,args,startTime);
});
};




/***/},

/***/"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=script&lang=js&":




function node_modulesBabelLoaderLibIndexJsNode_modulesVueLoaderLibIndexJsResourcesSrcViewsAppPagesPosVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! @babel/runtime/regenerator */"./node_modules/@babel/runtime/regenerator/index.js");
/* harmony import */var _babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0___default=/*#__PURE__*/__webpack_require__.n(_babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */var nprogress__WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! nprogress */"./node_modules/nprogress/nprogress.js");
/* harmony import */var nprogress__WEBPACK_IMPORTED_MODULE_1___default=/*#__PURE__*/__webpack_require__.n(nprogress__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */var vuex__WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! vuex */"./node_modules/vuex/dist/vuex.esm.js");
/* harmony import */var vue_easy_print__WEBPACK_IMPORTED_MODULE_3__=__webpack_require__(/*! vue-easy-print */"./node_modules/vue-easy-print/src/index.js");
/* harmony import */var vue_barcode__WEBPACK_IMPORTED_MODULE_4__=__webpack_require__(/*! vue-barcode */"./node_modules/vue-barcode/index.js");
/* harmony import */var vue_barcode__WEBPACK_IMPORTED_MODULE_4___default=/*#__PURE__*/__webpack_require__.n(vue_barcode__WEBPACK_IMPORTED_MODULE_4__);
/* harmony import */var vue_flag_icon__WEBPACK_IMPORTED_MODULE_5__=__webpack_require__(/*! vue-flag-icon */"./node_modules/vue-flag-icon/index.js");
/* harmony import */var _utils__WEBPACK_IMPORTED_MODULE_6__=__webpack_require__(/*! ./../../../utils */"./resources/src/utils/index.js");
/* harmony import */var _stripe_stripe_js__WEBPACK_IMPORTED_MODULE_7__=__webpack_require__(/*! @stripe/stripe-js */"./node_modules/@stripe/stripe-js/dist/stripe.esm.js");
/* harmony import */var vue_internet_checker__WEBPACK_IMPORTED_MODULE_8__=__webpack_require__(/*! vue-internet-checker */"./node_modules/vue-internet-checker/dist/vue-internet-checker.esm.js");
var _objectSpread2;



function asyncGeneratorStep(gen,resolve,reject,_next,_throw,key,arg){try{var info=gen[key](arg);var value=info.value;}catch(error){reject(error);return;}if(info.done){resolve(value);}else {Promise.resolve(value).then(_next,_throw);}}

function _asyncToGenerator(fn){return function(){var self=this,args=arguments;return new Promise(function(resolve,reject){var gen=fn.apply(self,args);function _next(value){asyncGeneratorStep(gen,resolve,reject,_next,_throw,"next",value);}function _throw(err){asyncGeneratorStep(gen,resolve,reject,_next,_throw,"throw",err);}_next(undefined);});};}

function ownKeys(object,enumerableOnly){var keys=Object.keys(object);if(Object.getOwnPropertySymbols){var symbols=Object.getOwnPropertySymbols(object);if(enumerableOnly){symbols=symbols.filter(function(sym){return Object.getOwnPropertyDescriptor(object,sym).enumerable;});}keys.push.apply(keys,symbols);}return keys;}

function _objectSpread(target){for(var i=1;i<arguments.length;i++){var source=arguments[i]!=null?arguments[i]:{};if(i%2){ownKeys(Object(source),true).forEach(function(key){_defineProperty(target,key,source[key]);});}else if(Object.getOwnPropertyDescriptors){Object.defineProperties(target,Object.getOwnPropertyDescriptors(source));}else {ownKeys(Object(source)).forEach(function(key){Object.defineProperty(target,key,Object.getOwnPropertyDescriptor(source,key));});}}return target;}

function _defineProperty(obj,key,value){if(key in obj){Object.defineProperty(obj,key,{value:value,enumerable:true,configurable:true,writable:true});}else {obj[key]=value;}return obj;}

//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//
//








/* harmony default export */__webpack_exports__["default"]={
components:{
vueEasyPrint:vue_easy_print__WEBPACK_IMPORTED_MODULE_3__["default"],
barcode:vue_barcode__WEBPACK_IMPORTED_MODULE_4___default.a,
FlagIcon:vue_flag_icon__WEBPACK_IMPORTED_MODULE_5__["default"],
vueInternetChecker:vue_internet_checker__WEBPACK_IMPORTED_MODULE_8__["default"]},

metaInfo:{
title:"POS"},

data:function data(){
return {
onLine:true,
langs:["en","fr","ar","de","es","it","Ind","thai","tr_ch","sm_ch","tur","ru","hn","vn"],
stripe:{},
stripe_key:"",
cardElement:{},
paymentProcessing:false,
typePosCurrent:"create_sale",
//default type
typePosProductFilter:"no_filter",
//default type filter
typePosProductFilterSort:"Highest",
//default type filter sort
payment:{
amount:"",
received_amount:"",
Reglement:"",
notes:""},

isLoading:true,
isShowModelUpdatePrice:false,
GrandTotal:0,
total:0,
Ref:"",
SearchProduct:"",
SearchBarcode:"",
clients:[],
online_users:[],
units:[],
warehouses:[],
payments:[],
products:[],
products_pos:[],
details:[],
detail:{},
categories:[],
sub_categories:[],
sub_sub_categories:[],
brands:[],
product_currentPage:1,
paginated_Products:"",
product_perPage:8,
//24 item in page pos
product_totalRows:"",
paginated_Brands:"",
brand_currentPage:1,
brand_perPage:3,
paginated_Category:"",
paginated_SubCategory:"",
paginated_SubSubCategory:"",
category_currentPage:1,
sub_category_currentPage:1,
sub_sub_category_currentPage:1,
category_perPage:3,
sub_category_perPage:3,
sub_sub_category_perPage:3,
barcodeFormat:"CODE128",
invoice_pos:{
sale:{
Ref:"",
notes:"",
client_name:"",
discount:"",
taxe:"",
date:"",
type_sale:"",
tax_rate:"",
shipping:"",
GrandTotal:"",
paid_amount:""},

details:[],
setting:{
logo:"",
CompanyName:"",
CompanyAdress:"",
email:"",
CompanyPhone:""}},


sale:{
warehouse_id:"",
client_id:"",
online_user_id:"",
tax_rate:0,
shipping:0,
discount:0,
TaxNet:0},

client:{
id:"",
name:"",
code:"",
email:"",
phone:"",
phone2:"",
country:"",
city:"",
adresse:""},

category_id:"",
sub_category_id:"",
sub_sub_category_id:"",
brand_id:"",
product:{
id:"",
code:"",
current:"",
quantity:"",
check_qty:"",
discount:"",
extra_discount:"",
extra_discount_dynamic:"",
DiscountNet:"",
discount_Method:"",
sale_unit_id:"",
fix_stock:"",
fix_price:"",
name:"",
unitSale:"",
upsales:"",
Net_price:"",
Unit_price:"",
Total_price:"",
subtotal:"",
product_id:"",
detail_id:"",
taxe:"",
tax_percent:"",
tax_method:"",
product_variant_id:""},

sound:"/audio/Beep.wav",
audio:new Audio("/audio/Beep.wav"),
offlineOrders:[]};

},
computed:_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapGetters"])(["currentUser"])),{},{
brand_totalRows:function brand_totalRows(){
return this.brands.length;
},
category_totalRows:function category_totalRows(){
return this.categories.length;
},
sub_category_totalRows:function sub_category_totalRows(){
return this.sub_categories.length;
},
sub_sub_category_totalRows:function sub_sub_category_totalRows(){
return this.sub_sub_categories.length;
},
isOnlineUser:function isOnlineUser(){
return ((this.currentUser.username||"").toLowerCase()==="online");
},
isOnlineEmployeeRequired:function isOnlineEmployeeRequired(){
return this.isOnlineUser&&!this.sale.online_user_id;
}}),

mounted:function mounted(){
this.changeSidebarProperties();
this.paginate_products(this.product_perPage,0);
},
methods:_objectSpread(_objectSpread(_objectSpread({},Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapActions"])(["changeSidebarProperties","changeThemeMode","logout"])),Object(vuex__WEBPACK_IMPORTED_MODULE_2__["mapGetters"])(["currentUser"])),{},(_objectSpread2={
status:function status(ele){
console.log(ele);
this.onLine=ele;

if(ele){
var stored_data=JSON.parse(localStorage.getItem('orders'));
this.offlineOrders=stored_data;
}
},
event:function event(ele){
console.log(ele);
},
logoutUser:function logoutUser(){
this.$store.dispatch("logout");
},
changeTypePos:function changeTypePos(value){
this.typePosCurrent=value;
},
changeTypePosProductFilter:function changeTypePosProductFilter(value){
this.typePosProductFilter=value;
this.getProducts(1);
},
changeTypePosProductFilterSort:function changeTypePosProductFilterSort(value){
this.typePosProductFilterSort=value;
this.getProducts(1);
},
loadStripe_payment:function loadStripe_payment(){
var _this=this;

return _asyncToGenerator(/*#__PURE__*/_babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0___default.a.mark(function _callee(){
var elements;
return _babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0___default.a.wrap(function _callee$(_context){
while(1){
switch(_context.prev=_context.next){
case 0:
_context.next=2;
return Object(_stripe_stripe_js__WEBPACK_IMPORTED_MODULE_7__["loadStripe"])("".concat(_this.stripe_key));

case 2:
_this.stripe=_context.sent;
elements=_this.stripe.elements();
_this.cardElement=elements.create("card",{
classes:{
base:"bg-gray-100 rounded border border-gray-300 focus:border-indigo-500 text-base outline-none text-gray-700 p-3 leading-8 transition-colors duration-200 ease-in-out"}});



_this.cardElement.mount("#card-element");

case 6:
case"end":
return _context.stop();}

}
},_callee);
}))();
},
//---------------------- Event Select Payment Method ------------------------------\\
Selected_PaymentMethod:function Selected_PaymentMethod(value){
var _this2=this;

if(value=="credit card"){
setTimeout(function(){
_this2.loadStripe_payment();
},500);
}
},
SetLocal:function SetLocal(locale){
this.$i18n.locale=locale;
this.$store.dispatch("language/setLanguage",locale);
Fire.$emit("ChangeLanguage");
},
handleFullScreen:function handleFullScreen(){
_utils__WEBPACK_IMPORTED_MODULE_6__["default"].toggleFullScreen();
}},
_defineProperty(_objectSpread2,"logoutUser",function logoutUser(){
this.logout();
}),_defineProperty(_objectSpread2,"Product_paginatePerPage",function Product_paginatePerPage(){
this.paginate_products(this.product_perPage,0);
}),_defineProperty(_objectSpread2,"paginate_products",function paginate_products(pageSize,pageNumber){
var itemsToParse=this.products;
this.paginated_Products=itemsToParse.slice(pageNumber*pageSize,(pageNumber+1)*pageSize);
}),_defineProperty(_objectSpread2,"Product_onPageChanged",function Product_onPageChanged(page){
this.paginate_products(this.product_perPage,page-1);
this.getProducts(page);
}),_defineProperty(_objectSpread2,"BrandpaginatePerPage",function BrandpaginatePerPage(){
this.paginate_Brands(this.brand_perPage,0);
}),_defineProperty(_objectSpread2,"paginate_Brands",function paginate_Brands(pageSize,pageNumber){
var itemsToParse=this.brands;
this.paginated_Brands=itemsToParse.slice(pageNumber*pageSize,(pageNumber+1)*pageSize);
}),_defineProperty(_objectSpread2,"BrandonPageChanged",function BrandonPageChanged(page){
this.paginate_Brands(this.brand_perPage,page-1);
}),_defineProperty(_objectSpread2,"Category_paginatePerPage",function Category_paginatePerPage(){
this.paginate_Category(this.category_perPage,0);
}),_defineProperty(_objectSpread2,"paginate_Category",function paginate_Category(pageSize,pageNumber){
var itemsToParse=this.categories;
this.paginated_Category=itemsToParse.slice(pageNumber*pageSize,(pageNumber+1)*pageSize);
}),_defineProperty(_objectSpread2,"Category_onPageChanged",function Category_onPageChanged(page){
this.paginate_Category(this.category_perPage,page-1);
}),_defineProperty(_objectSpread2,"SubCategory_paginatePerPage",function SubCategory_paginatePerPage(){
this.paginate_SubCategory(this.sub_category_perPage,0);
}),_defineProperty(_objectSpread2,"paginate_SubCategory",function paginate_SubCategory(pageSize,pageNumber){
var itemsToParse=this.sub_categories;
this.paginated_SubCategory=itemsToParse.slice(pageNumber*pageSize,(pageNumber+1)*pageSize);
}),_defineProperty(_objectSpread2,"SubCategory_onPageChanged",function SubCategory_onPageChanged(page){
this.paginate_SubCategory(this.sub_category_perPage,page-1);
}),_defineProperty(_objectSpread2,"SubSubCategory_paginatePerPage",function SubSubCategory_paginatePerPage(){
this.paginate_SubSubCategory(this.sub_sub_category_perPage,0);
}),_defineProperty(_objectSpread2,"paginate_SubSubCategory",function paginate_SubSubCategory(pageSize,pageNumber){
var itemsToParse=this.sub_sub_categories;
this.paginated_SubSubCategory=itemsToParse.slice(pageNumber*pageSize,(pageNumber+1)*pageSize);
}),_defineProperty(_objectSpread2,"SubSubCategory_onPageChanged",function SubSubCategory_onPageChanged(page){
this.paginate_SubSubCategory(this.sub_sub_category_perPage,page-1);
}),_defineProperty(_objectSpread2,"Submit_Pos",function Submit_Pos(){
var _this3=this;

// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
if(this.isOnlineEmployeeRequired){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
this.makeToast("warning","اختار موظفة الأونلاين",this.$t("Warning"));
return;
}
this.$refs.create_pos.validate().then(function(success){
if(!success){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

if(_this3.sale.client_id==""||_this3.sale.client_id===null){
_this3.makeToast("danger",_this3.$t("Choose_Customer"),_this3.$t("Failed"));
}else if(_this3.sale.warehouse_id==""||_this3.sale.warehouse_id===null){
_this3.makeToast("danger",_this3.$t("Choose_Warehouse"),_this3.$t("Failed"));
}else {
_this3.makeToast("danger",_this3.$t("Please_fill_the_form_correctly"),_this3.$t("Failed"));
}
}else {
if(_this3.verifiedForm()){
Fire.$emit("pay_now");
}else {
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}
}
});
}),_defineProperty(_objectSpread2,"submit_Update_Detail",function submit_Update_Detail(){
var _this4=this;

this.$refs.Update_Detail.validate().then(function(success){
if(!success){
return;
}else {
_this4.Update_Detail();
}
});
}),_defineProperty(_objectSpread2,"Submit_Payment",function Submit_Payment(){
var _this5=this;

// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
this.$refs.Add_payment.validate().then(function(success){
if(!success){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this5.makeToast("danger",_this5.$t("Please_fill_the_form_correctly"),_this5.$t("Failed"));
}else {
if(_this5.payment.amount>_this5.payment.received_amount){
_this5.makeToast("warning",_this5.$t("Paying_amount_is_greater_than_Received_amount"),_this5.$t("Warning"));

_this5.payment.received_amount=0;
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}else if(_this5.payment.amount>_this5.GrandTotal){
_this5.makeToast("warning",_this5.$t("Paying_amount_is_greater_than_Grand_Total"),_this5.$t("Warning"));

_this5.payment.amount=0;
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}else {
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
_this5.$swal({
title:"تأكيد البيع",
text:"هل أنت متأكد من إتمام عملية البيع؟",
icon:"question",
showCancelButton:true,
confirmButtonText:"تأكيد",
cancelButtonText:"إلغاء",
customClass:{
popup:"pos-sale-confirm-popup"
}
}).then(function(result){
if(result.value){
_this5.CreatePOS();
}
});
}
}
});
}),_defineProperty(_objectSpread2,"Submit_Customer",function Submit_Customer(){
var _this6=this;

// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
this.$refs.Create_Customer.validate().then(function(success){
if(!success){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this6.makeToast("danger",_this6.$t("Please_fill_the_form_correctly"),_this6.$t("Failed"));
}else {
_this6.Create_Client();
}
});
}),_defineProperty(_objectSpread2,"Create_Client",function Create_Client(){
var _this7=this;

axios.post("clients",{
name:this.client.name,
email:this.client.email,
phone:this.client.phone,
phone2:this.client.phone2,
country:this.client.country,
city:this.client.city,
adresse:this.client.adresse}).
then(function(response){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this7.makeToast("success",_this7.$t("Create.TitleCustomer"),_this7.$t("Success"));

_this7.Get_Client_Without_Paginate();

_this7.$bvModal.hide("New_Customer");
})["catch"](function(error){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this7.makeToast("danger",_this7.$t("InvalidData"),_this7.$t("Failed"));
});
}),_defineProperty(_objectSpread2,"New_Client",function New_Client(){
this.reset_Form_client();
this.$bvModal.show("New_Customer");
}),_defineProperty(_objectSpread2,"reset_Form_client",function reset_Form_client(){
this.client={
id:"",
name:"",
email:"",
phone:"",
phone2:"",
country:"",
city:"",
adresse:""};

}),_defineProperty(_objectSpread2,"Get_Client_Without_Paginate",function Get_Client_Without_Paginate(){
var _this8=this;

axios.get("Get_Clients_Without_Paginate").then(function(_ref){
var data=_ref.data;
return _this8.clients=data;
});
}),_defineProperty(_objectSpread2,"getValidationState",function getValidationState(_ref2){
var dirty=_ref2.dirty,
validated=_ref2.validated,
_ref2$valid=_ref2.valid,
valid=_ref2$valid===void 0?null:_ref2$valid;
return dirty||validated?valid:null;
}),_defineProperty(_objectSpread2,"makeToast",function makeToast(variant,msg,title){
this.$root.$bvToast.toast(msg,{
title:title,
variant:variant,
solid:true});

}),_defineProperty(_objectSpread2,"Selected_Warehouse",function Selected_Warehouse(value){
this.Get_Products_By_Warehouse(value);
this.getProducts(1);
}),_defineProperty(_objectSpread2,"Get_Products_By_Warehouse",function Get_Products_By_Warehouse(id){
var _this9=this;

axios.get("Products/Warehouse/"+id+"?stock="+1).then(function(response){
_this9.products_pos=response.data;
})["catch"](function(response){});
}),_defineProperty(_objectSpread2,"hasAvailableStock",function hasAvailableStock(product){
if(!product||Number(product.qte_sale||product.current||0)<=0){
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
return false;
}

return true;
}),_defineProperty(_objectSpread2,"add_product",function add_product(code){
this.audio.play();
if(!this.hasAvailableStock(this.product)){
this.$refs.autocomplete.value="";
return;
}

if(this.details.some(function(detail){
return detail.code===code;
})){
this.increment_qty_scanner(code);// this.makeToast("warning", this.$t("AlreadyAdd"), this.$t("Warning"));
// Complete the animation of theprogress bar.

nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}else {
if(this.details.length>0){
this.order_detail_id();
}else if(this.details.length===0){
this.product.detail_id=1;
}

this.details.push(this.product);
}// this.SearchBarcode = '';


this.$refs.autocomplete.value="";
}),_defineProperty(_objectSpread2,"order_detail_id",function order_detail_id(){
this.product.detail_id=0;
var len=this.details.length;
this.product.detail_id=this.details[len-1].detail_id+1;
}),_defineProperty(_objectSpread2,"Get_sales_units",function Get_sales_units(value){
var _this10=this;

axios.get("Get_sales_units?id="+value).then(function(_ref3){
var data=_ref3.data;
return _this10.units=data;
});
}),_defineProperty(_objectSpread2,"GetExtraDiscountDynamic",function GetExtraDiscountDynamic(product_id,qty){
for(var i=0;i<this.details.length;i++){
for(var j=0;j<this.details[i].upsales.length;j++){
if(this.details[i].upsales[j].product_id==product_id){
if(this.details[i].upsales[j].qty==qty){
this.details[i].extra_discount_dynamic=this.details[i].upsales[j].discount;
break;
}else this.details[i].extra_discount_dynamic=0;
}
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"Modal_Update_Detail_ICON",function Modal_Update_Detail_ICON(detail){
this.isShowModelUpdatePrice=true;
this.Modal_Update_Detail(detail);
}),_defineProperty(_objectSpread2,"Modal_Update_Detail",function Modal_Update_Detail(detail){
this.detail={};
this.Get_sales_units(detail.product_id);
this.detail.detail_id=detail.detail_id;
this.detail.sale_unit_id=detail.sale_unit_id;
this.detail.name=detail.name;
this.detail.Unit_price=detail.Unit_price;
this.detail.fix_price=detail.fix_price;
this.detail.fix_stock=detail.fix_stock;
this.detail.current=detail.current;
this.detail.tax_method=detail.tax_method;
this.detail.discount_Method=detail.discount_Method;
this.detail.discount=detail.discount;
this.detail.extra_discount=detail.extra_discount;
this.detail.extra_discount_dynamic=detail.extra_discount_dynamic;
this.detail.quantity=detail.quantity;
this.detail.tax_percent=detail.tax_percent;
if(this.isShowModelUpdatePrice)this.$bvModal.show("form_Update_Detail");
this.Update_Detail();
}),_defineProperty(_objectSpread2,"Update_Detail",function Update_Detail(){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id===this.detail.detail_id){
// this.convert_unit();
for(var k=0;k<this.units.length;k++){
if(this.units[k].id==this.detail.sale_unit_id){
if(this.units[k].operator=="/"){
this.details[i].current=this.detail.fix_stock*this.units[k].operator_value;
this.details[i].unitSale=this.units[k].ShortName;
}else {
this.details[i].current=this.detail.fix_stock/this.units[k].operator_value;
this.details[i].unitSale=this.units[k].ShortName;
}
}
}

if(this.details[i].current<this.details[i].quantity){
this.details[i].quantity=this.details[i].current;
}else {
this.details[i].quantity=1;
}

this.details[i].Unit_price=this.detail.Unit_price;
this.details[i].tax_percent=this.detail.tax_percent;
this.details[i].tax_method=this.detail.tax_method;
this.details[i].discount_Method=this.detail.discount_Method;
this.details[i].discount=this.detail.discount;
this.details[i].extra_discount=this.detail.extra_discount;
this.details[i].extra_discount_dynamic=this.detail.extra_discount_dynamic;
this.details[i].sale_unit_id=this.detail.sale_unit_id;

if(this.details[i].discount_Method=="2"){
//Fixed
this.details[i].DiscountNet=this.details[i].discount;
}else {
//Percentage %
this.details[i].DiscountNet=parseFloat(this.details[i].Unit_price*this.details[i].discount/100);
}

if(this.details[i].tax_method=="1"){
//Exclusive
this.details[i].Net_price=parseFloat(this.details[i].Unit_price-this.details[i].DiscountNet);
this.details[i].taxe=parseFloat(this.details[i].tax_percent*(this.details[i].Unit_price-this.details[i].DiscountNet)/100);
this.details[i].Total_price=parseFloat(this.details[i].Net_price+this.details[i].taxe);
}else {
//Inclusive
this.details[i].Net_price=parseFloat((this.details[i].Unit_price-this.details[i].DiscountNet)/(this.details[i].tax_percent/100+1));
this.details[i].taxe=parseFloat(this.details[i].Unit_price-this.details[i].Net_price-this.details[i].DiscountNet);
this.details[i].Total_price=parseFloat(this.details[i].Net_price+this.details[i].taxe);
}

this.$forceUpdate();
}
}

this.CaclulTotal();
this.$bvModal.hide("form_Update_Detail");
this.isShowModelUpdatePrice=false;
}),_defineProperty(_objectSpread2,"verifiedForm",function verifiedForm(){
if(this.details.length<=0){
this.makeToast("warning",this.$t("AddProductToList"),this.$t("Warning"));
return false;
}else {
var count=0;

for(var i=0;i<this.details.length;i++){
if(this.details[i].quantity==""||this.details[i].quantity===0||this.details[i].quantity<1){
count+=1;
}else if(this.details[i].quantity>this.details[i].current){
this.details[i].quantity=this.details[i].current;
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
return false;
}
}

if(count>0){
this.makeToast("warning",this.$t("AddQuantity"),this.$t("Warning"));
return false;
}else {
return true;
}
}
}),_defineProperty(_objectSpread2,"print_pos",function print_pos(){
var divContents=document.getElementById("invoice-POS").innerHTML;
var printWindow=window.open("","_blank","height=500,width=500");

if(printWindow){
printWindow.document.open();
printWindow.document.write("\n                    <html>\n                    <head>\n                        <meta charset=\"UTF-8\">\n                        <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n                        <meta http-equiv=\"X-UA-Compatible\" content=\"ie=edge\">\n                        <link rel=\"stylesheet\" href=\"/css/pos_print.css\">\n                        <style>\n                            @media print {\n                                body {\n                                    direction: rtl;\n                                }\n                            }\n                        </style>\n                    </head>\n                    <body>\n                        ".concat(divContents,"\n                    </body>\n                    </html>\n                "));
printWindow.document.close();

printWindow.onload=function(){
printWindow.focus();
printWindow.print();
printWindow.close();
};
}else {
alert("Please allow popups for this website.");
}
}),_defineProperty(_objectSpread2,"Invoice_POS",function Invoice_POS(id){
var _this11=this;

// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
axios.get("Sales/Print_Invoice/"+id).then(function(response){
_this11.invoice_pos=response.data;
_this11.payments=response.data.payments;// Complete the animation of the  progress bar.

nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this11.$bvModal.show("Show_invoice");
// setTimeout(() => this.print_pos(), 1000);//to load script
})["catch"](function(){
// Complete the animation of the  progress bar.
setTimeout(function(){
return nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
},500);
});
}),_defineProperty(_objectSpread2,"processPayment",function processPayment(){
var _this12=this;

return _asyncToGenerator(/*#__PURE__*/_babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0___default.a.mark(function _callee2(){
var _yield$_this12$stripe,token,error;

return _babel_runtime_regenerator__WEBPACK_IMPORTED_MODULE_0___default.a.wrap(function _callee2$(_context2){
while(1){
switch(_context2.prev=_context2.next){
case 0:
_this12.paymentProcessing=true;
_context2.next=3;
return _this12.stripe.createToken(_this12.cardElement);

case 3:
_yield$_this12$stripe=_context2.sent;
token=_yield$_this12$stripe.token;
error=_yield$_this12$stripe.error;

if(error){
_this12.paymentProcessing=false;
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this12.makeToast("danger",_this12.$t("InvalidData"),_this12.$t("Failed"));
}else {
axios.post("pos/CreatePOS",{
client_id:_this12.sale.client_id,
online_user_id:_this12.sale.online_user_id,
warehouse_id:_this12.sale.warehouse_id,
type_sale:_this12.typePosCurrent,
tax_rate:_this12.sale.tax_rate,
TaxNet:_this12.sale.TaxNet,
discount:_this12.sale.discount,
shipping:_this12.sale.shipping,
details:_this12.details,
GrandTotal:_this12.GrandTotal,
payment:_this12.payment,
change:parseFloat(_this12.payment.received_amount-_this12.payment.amount).toFixed(2),
token:token.id}).
then(function(response){
if(response.data.success===true){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this12.Invoice_POS(response.data.id);

_this12.$bvModal.hide("Add_Payment");

_this12.Reset_Pos();
}

_this12.paymentProcessing=false;
})["catch"](function(error){
_this12.paymentProcessing=false;// Complete the animation of theprogress bar.

console.log(error.errors);
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this12.makeToast("danger",_this12.$t("InvalidData"),_this12.$t("Failed"));

_this12.makeToast("danger",error.errors,_this12.$t("Failed"));
});
}

case 7:
case"end":
return _context2.stop();}

}
},_callee2);
}))();
}),_defineProperty(_objectSpread2,"CreatePOS",function CreatePOS(){
var _this13=this;

nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
if(!this.verifiedForm()){
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
return;
}
this.paymentProcessing=true;//to disable button confirm

if(this.payment.Reglement=="credit card"){
if(this.stripe_key!=""){
this.processPayment();
}else {
this.makeToast("danger",this.$t("credit_card_account_not_available"),this.$t("Failed"));
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}
}else {
if(this.onLine){
axios.post("pos/CreatePOS",{
client_id:this.sale.client_id,
online_user_id:this.sale.online_user_id,
warehouse_id:this.sale.warehouse_id,
type_sale:this.typePosCurrent,
tax_rate:this.sale.tax_rate,
TaxNet:this.sale.TaxNet,
discount:this.sale.discount,
shipping:this.sale.shipping,
details:this.details,
GrandTotal:this.GrandTotal,
payment:this.payment,
change:parseFloat(this.payment.received_amount-this.payment.amount).toFixed(2)}).
then(function(response){
if(response.data.success===true){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this13.Invoice_POS(response.data.id);

_this13.$bvModal.hide("Add_Payment");

_this13.Reset_Pos();
}

_this13.paymentProcessing=false;
})["catch"](function(error){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this13.makeToast("danger",_this13.$t("InvalidData"),_this13.$t("Failed"));

_this13.paymentProcessing=false;
console.log(error.errors);

_this13.makeToast("danger",error.errors,_this13.$t("Failed"));
});
}else {
var order={
client_id:this.sale.client_id,
online_user_id:this.sale.online_user_id,
warehouse_id:this.sale.warehouse_id,
type_sale:this.typePosCurrent,
tax_rate:this.sale.tax_rate,
TaxNet:this.sale.TaxNet,
discount:this.sale.discount,
shipping:this.sale.shipping,
details:this.details,
GrandTotal:this.GrandTotal,
payment:this.payment,
change:parseFloat(this.payment.received_amount-this.payment.amount).toFixed(2)};

this.addOrder(order);
}
}
}),_defineProperty(_objectSpread2,"submit_offline_orders",function submit_offline_orders(){
var _this14=this;

this.offlineOrders.forEach(function(order){
axios.post("pos/CreatePOS",{
client_id:order.client_id,
online_user_id:order.online_user_id,
warehouse_id:order.warehouse_id,
type_sale:order.typePosCurrent,
tax_rate:order.tax_rate,
TaxNet:order.TaxNet,
discount:order.discount,
shipping:order.shipping,
details:order.details,
GrandTotal:order.GrandTotal,
payment:order.payment,
change:order.change}).
then(function(response){
if(response.data.success===true){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();

_this14.Invoice_POS(response.data.id);
}

_this14.paymentProcessing=false;
});
});
this.offlineOrders=[];
localStorage.clear();
}),_defineProperty(_objectSpread2,"addOrder",function addOrder(order){
this.offlineOrders.push(order);
localStorage.setItem('orders',JSON.stringify(this.offlineOrders));// Reset pos:

nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
this.$bvModal.hide("Add_Payment");
this.paymentProcessing=false;
this.typePosCurrent="create_sale";
this.details=[];
this.product={};
this.payment={
amount:"",
received_amount:"",
Reglement:"",
notes:""};

this.sale.tax_rate=0;
this.sale.TaxNet=0;
this.sale.online_user_id="";
this.sale.shipping=0;
this.sale.discount=0;
this.GrandTotal=0;
this.total=0;
this.category_id="";
this.sub_category_id="";
this.sub_sub_category_id="";
this.brand_id="";
}),_defineProperty(_objectSpread2,"formatNumber",function formatNumber(number,dec){
var value=(typeof number==="string"?number:number.toString()).split(".");
if(dec<=0)return value[0];
var formated=value[1]||"";
if(formated.length>dec)return "".concat(value[0],".").concat(formated.substr(0,dec));

while(formated.length<dec){
formated+="0";
}

return "".concat(value[0],".").concat(formated);
}),_defineProperty(_objectSpread2,"Get_Product_Details",function Get_Product_Details(product,product_id){
var _this15=this;

axios.get("Products/"+product_id).then(function(response){
_this15.product.discount=0;
_this15.product.extra_discount=0;
_this15.product.extra_discount_dynamic=0;
_this15.product.DiscountNet=0;
_this15.product.discount_Method="2";
_this15.product.product_id=response.data.id;
_this15.product.name=response.data.name;
_this15.product.Net_price=response.data.Net_price;
_this15.product.Total_price=response.data.Total_price;
_this15.product.Unit_price=response.data.Unit_price;
_this15.product.taxe=response.data.tax_price;
_this15.product.tax_method=response.data.tax_method;
_this15.product.tax_percent=response.data.tax_percent;
_this15.product.unitSale=response.data.unitSale;
_this15.product.upsales=response.data.upsales;
_this15.product.product_variant_id=product.product_variant_id;
_this15.product.code=product.code;
_this15.product.fix_price=response.data.fix_price;
_this15.product.sale_unit_id=response.data.sale_unit_id;

_this15.add_product(product.code);

_this15.CaclulTotal();// Complete the animation of theprogress bar.


nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
});
}),_defineProperty(_objectSpread2,"CaclulTotal",function CaclulTotal(){
this.total=0;

for(var i=0;i<this.details.length;i++){
var tax=this.details[i].taxe*this.details[i].quantity;
this.details[i].subtotal=parseFloat(this.details[i].quantity*this.details[i].Net_price+tax-this.details[i].extra_discount-this.details[i].extra_discount_dynamic);
this.total=parseFloat(this.total+this.details[i].subtotal);
}

var total_without_discount=parseFloat(this.total-this.sale.discount);
this.sale.TaxNet=parseFloat(total_without_discount*this.sale.tax_rate/100);
this.GrandTotal=parseFloat(total_without_discount+this.sale.TaxNet+this.sale.shipping);
}),_defineProperty(_objectSpread2,"Verified_Qty",function Verified_Qty(detail,id){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id===id){
if(isNaN(detail.quantity)){
this.details[i].quantity=detail.current;
}

if(detail.quantity>detail.current){
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
this.details[i].quantity=detail.current;
}else {
this.details[i].quantity=detail.quantity;
}

this.GetExtraDiscountDynamic(this.details[i].product_id,this.details[i].quantity);//to update extra_discount_dynamic
}
}

this.$forceUpdate();
this.CaclulTotal();
}),_defineProperty(_objectSpread2,"Verified_Discount",function Verified_Discount(detail,id){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id===id){
if(!isNaN(detail.discount)){
this.details[i].discount=detail.discount;
this.details[i].discount_Method="2";
this.Modal_Update_Detail(this.details[i]);
}
}
}

this.$forceUpdate();
this.CaclulTotal();
}),_defineProperty(_objectSpread2,"increment_qty_scanner",function increment_qty_scanner(code){
for(var i=0;i<this.details.length;i++){
if(this.details[i].code===code){
if(this.details[i].quantity+1>this.details[i].current){
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
}else {
this.details[i].quantity++;
}

this.GetExtraDiscountDynamic(this.details[i].product_id,this.details[i].quantity);//to update extra_discount_dynamic
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"increment",function increment(id){
console.log(id);

for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id==id){
if(this.details[i].quantity+1>this.details[i].current){
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
}else {
this.details[i].quantity++;
}

this.GetExtraDiscountDynamic(this.details[i].product_id,this.details[i].quantity);//to update extra_discount_dynamic
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"decrement",function decrement(detail,id){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id==id){
if(detail.quantity-1>detail.current||detail.quantity-1<1){
this.makeToast("warning",this.$t("LowStock"),this.$t("Warning"));
}else {
this.details[i].quantity--;
}

this.GetExtraDiscountDynamic(this.details[i].product_id,this.details[i].quantity);//to update extra_discount_dynamic
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"Verified_Extra_Discount",function Verified_Extra_Discount(detail,id){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id===id){
if(!isNaN(detail.extra_discount)){
this.details[i].extra_discount=detail.extra_discount;
this.Modal_Update_Detail(this.details[i]);
}
}
}

this.$forceUpdate();
this.CaclulTotal();
}),_defineProperty(_objectSpread2,"increment_discount",function increment_discount(id){
console.log(id);

for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id==id){
this.details[i].extra_discount++;// this.details[i].discount_Method = "2";

this.Modal_Update_Detail(this.details[i]);
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"decrement_discount",function decrement_discount(detail,id){
for(var i=0;i<this.details.length;i++){
if(this.details[i].detail_id==id){
this.details[i].extra_discount--;// this.details[i].discount_Method = "2";

this.Modal_Update_Detail(this.details[i]);
}
}

this.CaclulTotal();
this.$forceUpdate();
}),_defineProperty(_objectSpread2,"keyup_OrderTax",function keyup_OrderTax(){
if(isNaN(this.sale.tax_rate)){
this.sale.tax_rate=0;
}else {
this.CaclulTotal();
}
}),_defineProperty(_objectSpread2,"keyup_Discount",function keyup_Discount(){
if(isNaN(this.sale.discount)){
this.sale.discount=0;
}else {
this.CaclulTotal();
}
}),_defineProperty(_objectSpread2,"keyup_Shipping",function keyup_Shipping(){
if(isNaN(this.sale.shipping)){
this.sale.shipping=0;
}else {
this.CaclulTotal();
}
}),_defineProperty(_objectSpread2,"Verified_paidAmount",function Verified_paidAmount(){
if(isNaN(this.payment.amount)){
this.payment.amount=0;
}else {
if(this.payment.amount>this.payment.received_amount){
this.makeToast("warning",this.$t("Paying_amount_is_greater_than_Received_amount"),this.$t("Warning"));
this.payment.amount=0;
}else if(this.payment.amount>this.GrandTotal){
this.makeToast("warning",this.$t("Paying_amount_is_greater_than_Grand_Total"),this.$t("Warning"));
this.payment.amount=0;
}
}
}),_defineProperty(_objectSpread2,"Verified_Received_Amount",function Verified_Received_Amount(){
if(isNaN(this.payment.received_amount)){
this.payment.received_amount=0;
}
}),_defineProperty(_objectSpread2,"delete_Product_Detail",function delete_Product_Detail(id){
for(var i=0;i<this.details.length;i++){
if(id===this.details[i].detail_id){
this.details.splice(i,1);
this.CaclulTotal();
}
}
}),_defineProperty(_objectSpread2,"Reset_Pos",function Reset_Pos(){
this.typePosCurrent="create_sale";
this.details=[];
this.product={};
this.payment={
amount:"",
received_amount:"",
Reglement:"",
notes:""};

this.sale.tax_rate=0;
this.sale.TaxNet=0;
this.sale.shipping=0;
this.sale.discount=0;
this.GrandTotal=0;
this.total=0;
this.category_id="";
this.sub_category_id="";
this.sub_sub_category_id="";
this.brand_id="";
this.Selected_Warehouse(this.sale.warehouse_id);// new to get new data and new qty
}),_defineProperty(_objectSpread2,"getResultValue",function getResultValue(result){
return result.code+" "+"("+result.name+")";
}),_defineProperty(_objectSpread2,"Submit_SearchProduct",function Submit_SearchProduct(result){
if(!this.hasAvailableStock(result)){
this.$refs.autocomplete.value="";
return;
}

this.product={};
this.product.code=result.code;// this.product.stock = result.qte_sale;

this.product.current=result.qte_sale;
this.product.fix_stock=result.qte;

if(result.qte_sale<1){
this.product.quantity=result.qte_sale;
}else {
this.product.quantity=1;
}

this.product.product_variant_id=result.product_variant_id;
this.Get_Product_Details(result,result.id);
this.$refs.autocomplete.value="";
}),_defineProperty(_objectSpread2,"search",function search(input){
if(input.length<1){
return this.products_pos;//view all products when click search bar
}

if(this.sale.warehouse_id!=""){
var product_filter=this.products_pos.filter(function(product){
return product.code===input||product.barcode.includes(input);
});

if(product_filter.length===1){
if(this.hasAvailableStock(product_filter[0])){
this.Check_Product_Exist(product_filter[0],product_filter[0].id);
}
}else {
this.getProducts(1,input);
return this.products_pos.filter(function(product){
return product.name.toLowerCase().includes(input.toLowerCase())||product.code.toLowerCase().includes(input.toLowerCase())||product.barcode.toLowerCase().includes(input.toLowerCase());
});
}
}else {
this.makeToast("warning",this.$t("SelectWarehouse"),this.$t("Warning"));
}
}),_defineProperty(_objectSpread2,"Check_Product_Exist",function Check_Product_Exist(product,id){
if(!this.hasAvailableStock(product)){
return;
}
// this.audio.play();
// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
this.product={};
this.product.current=product.qte_sale;
this.product.fix_stock=product.qte;

if(product.qte_sale<1){
this.product.quantity=product.qte_sale;
}else {
this.product.quantity=1;
}

this.Get_Product_Details(product,id);
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
}),_defineProperty(_objectSpread2,"Products_by_Category",function Products_by_Category(id){
this.category_id=id;
this.getProducts(1);
}),_defineProperty(_objectSpread2,"Products_by_SubCategory",function Products_by_SubCategory(id){
this.sub_category_id=id;
this.getProducts(1);
}),_defineProperty(_objectSpread2,"Products_by_SubSubCategory",function Products_by_SubSubCategory(id){
this.sub_sub_category_id=id;
this.getProducts(1);
}),_defineProperty(_objectSpread2,"Products_by_Brands",function Products_by_Brands(id){
this.brand_id=id;
this.getProducts(1);
}),_defineProperty(_objectSpread2,"getAllCategory",function getAllCategory(){
this.category_id="";
this.sub_category_id="";
this.getProducts(1);
}),_defineProperty(_objectSpread2,"getAllSubCategory",function getAllSubCategory(){
this.sub_category_id="";
this.getProducts(1);
}),_defineProperty(_objectSpread2,"getAllSubSubCategory",function getAllSubSubCategory(){
this.sub_sub_category_id="";
this.getProducts(1);
}),_defineProperty(_objectSpread2,"GetAllBrands",function GetAllBrands(){
this.brand_id="";
this.getProducts(1);
}),_defineProperty(_objectSpread2,"getProducts",function getProducts(){
var _this16=this;

var page=arguments.length>0&&arguments[0]!==undefined?arguments[0]:1;
var query=arguments.length>1&&arguments[1]!==undefined?arguments[1]:"";
// Start the progress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.start();
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.set(0.1);
axios.get("GetProductsByParametre?page="+page+"&category_id="+this.category_id+"&sub_category_id="+this.sub_category_id+"&sub_sub_category_id="+this.sub_sub_category_id+"&brand_id="+this.brand_id+"&typePosProductFilter="+this.typePosProductFilter+"&typePosProductFilterSort="+this.typePosProductFilterSort+"&warehouse_id="+this.sale.warehouse_id+"&query="+query+"&stock="+1).then(function(response){
_this16.products=response.data.products;
_this16.sub_categories=response.data.sub_categories;
_this16.sub_sub_categories=response.data.sub_sub_categories;
_this16.product_totalRows=response.data.totalRows;

_this16.Product_paginatePerPage();

_this16.Category_paginatePerPage();

_this16.SubCategory_paginatePerPage();

_this16.SubSubCategory_paginatePerPage();// Complete the animation of theprogress bar.


nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
})["catch"](function(response){
// Complete the animation of theprogress bar.
nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
});
}),_defineProperty(_objectSpread2,"GetElementsPos",function GetElementsPos(){
var _this17=this;

axios.get("pos/GetELementPos").then(function(response){
_this17.clients=response.data.clients;
_this17.online_users=response.data.online_users;
_this17.warehouses=response.data.warehouses;
_this17.categories=response.data.categories;
_this17.sub_categories=response.data.sub_categories;
_this17.sub_sub_categories=response.data.sub_sub_categories;
_this17.brands=response.data.brands;
_this17.sale.warehouse_id=response.data.defaultWarehouse;
_this17.sale.client_id=response.data.defaultClient;

_this17.getProducts();

if(response.data.defaultWarehouse!=""){
_this17.Get_Products_By_Warehouse(response.data.defaultWarehouse);
}

_this17.paginate_Brands(_this17.brand_perPage,0);

_this17.paginate_Category(_this17.category_perPage,0);

_this17.paginate_SubCategory(_this17.sub_category_perPage,0);

_this17.paginate_SubSubCategory(_this17.sub_sub_category_perPage,0);

_this17.stripe_key=response.data.stripe_key;
_this17.isLoading=false;
})["catch"](function(response){
_this17.isLoading=false;
});
}),_objectSpread2)),
//-------------------- Created Function -----\\
created:function created(){
var _this18=this;

this.GetElementsPos();
Fire.$on("pay_now",function(){
setTimeout(function(){
_this18.payment.amount=_this18.formatNumber(_this18.GrandTotal,2);
_this18.payment.received_amount=_this18.formatNumber(_this18.GrandTotal,2);
_this18.payment.Reglement="Cash";

_this18.$bvModal.show("Add_Payment");// Complete the animation of theprogress bar.


nprogress__WEBPACK_IMPORTED_MODULE_1___default.a.done();
},500);
});
}};


/***/},

/***/"./node_modules/css-loader/index.js?!./node_modules/vue-loader/lib/loaders/stylePostLoader.js!./node_modules/postcss-loader/src/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&":




function node_modulesCssLoaderIndexJsNode_modulesVueLoaderLibLoadersStylePostLoaderJsNode_modulesPostcssLoaderSrcIndexJsNode_modulesVueLoaderLibIndexJsResourcesSrcViewsAppPagesPosVueVueTypeStyleIndex0LangCss(module,exports,__webpack_require__){

exports=module.exports=__webpack_require__(/*! ../../../../../node_modules/css-loader/lib/css-base.js */"./node_modules/css-loader/lib/css-base.js")(false);
// imports


// module
exports.push([module.i,"\n.total {\n    font-weight: bold;\n    font-size: 14px;\n    /* text-transform: uppercase; */\n    /* height: 50px; */\n}\n",""]);

// exports


/***/},

/***/"./node_modules/style-loader/index.js!./node_modules/css-loader/index.js?!./node_modules/vue-loader/lib/loaders/stylePostLoader.js!./node_modules/postcss-loader/src/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&":




function node_modulesStyleLoaderIndexJsNode_modulesCssLoaderIndexJsNode_modulesVueLoaderLibLoadersStylePostLoaderJsNode_modulesPostcssLoaderSrcIndexJsNode_modulesVueLoaderLibIndexJsResourcesSrcViewsAppPagesPosVueVueTypeStyleIndex0LangCss(module,exports,__webpack_require__){


var content=__webpack_require__(/*! !../../../../../node_modules/css-loader??ref--6-1!../../../../../node_modules/vue-loader/lib/loaders/stylePostLoader.js!../../../../../node_modules/postcss-loader/src??ref--6-2!../../../../../node_modules/vue-loader/lib??vue-loader-options!./pos.vue?vue&type=style&index=0&lang=css& */"./node_modules/css-loader/index.js?!./node_modules/vue-loader/lib/loaders/stylePostLoader.js!./node_modules/postcss-loader/src/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&");

if(typeof content==='string')content=[[module.i,content,'']];

var transform;



var options={"hmr":true};

options.transform=transform;
options.insertInto=undefined;

var update=__webpack_require__(/*! ../../../../../node_modules/style-loader/lib/addStyles.js */"./node_modules/style-loader/lib/addStyles.js")(content,options);

if(content.locals)module.exports=content.locals;

/***/},

/***/"./node_modules/vue-internet-checker/dist/vue-internet-checker.esm.js":




function node_modulesVueInternetCheckerDistVueInternetCheckerEsmJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
var script={
created:function created(){
var _this=this;

window.addEventListener('online',function(event){
_this.$emit('status',true);

_this.$emit('event',event);
});
window.addEventListener('offline',function(event){
_this.$emit('status',false);

_this.$emit('event',event);
});
}};


function normalizeComponent(template,style,script,scopeId,isFunctionalTemplate,moduleIdentifier,shadowMode,createInjector,createInjectorSSR,createInjectorShadow){
if(typeof shadowMode!=='boolean'){
createInjectorSSR=createInjector;
createInjector=shadowMode;
shadowMode=false;
}

var options=typeof script==='function'?script.options:script;

if(template&&template.render){
options.render=template.render;
options.staticRenderFns=template.staticRenderFns;
options._compiled=true;

if(isFunctionalTemplate){
options.functional=true;
}
}

if(scopeId){
options._scopeId=scopeId;
}

var hook;

if(moduleIdentifier){
hook=function hook(context){
context=context||this.$vnode&&this.$vnode.ssrContext||this.parent&&this.parent.$vnode&&this.parent.$vnode.ssrContext;

if(!context&&typeof __VUE_SSR_CONTEXT__!=='undefined'){
context=__VUE_SSR_CONTEXT__;
}

if(style){
style.call(this,createInjectorSSR(context));
}

if(context&&context._registeredComponents){
context._registeredComponents.add(moduleIdentifier);
}
};

options._ssrRegister=hook;
}else if(style){
hook=shadowMode?function(context){
style.call(this,createInjectorShadow(context,this.$root.$options.shadowRoot));
}:function(context){
style.call(this,createInjector(context));
};
}

if(hook){
if(options.functional){
var originalRender=options.render;

options.render=function renderWithStyleInjection(h,context){
hook.call(context);
return originalRender(h,context);
};
}else {
var existing=options.beforeCreate;
options.beforeCreate=existing?[].concat(existing,hook):[hook];
}
}

return script;
}

/* script */
var __vue_script__=script;

/* template */
var __vue_render__=function __vue_render__(){
var _vm=this;
var _h=_vm.$createElement;
var _c=_vm._self._c||_h;
return _c("div");
};
var __vue_staticRenderFns__=[];
__vue_render__._withStripped=true;

/* style */
var __vue_inject_styles__=undefined;
/* scoped */
var __vue_scope_id__=undefined;
/* module identifier */
var __vue_module_identifier__=undefined;
/* functional template */
var __vue_is_functional_template__=false;
/* style inject */

/* style inject SSR */

/* style inject shadow dom */



var __vue_component__=/*#__PURE__*/normalizeComponent(
{render:__vue_render__,staticRenderFns:__vue_staticRenderFns__},
__vue_inject_styles__,
__vue_script__,
__vue_scope_id__,
__vue_is_functional_template__,
__vue_module_identifier__,
false,
undefined,
undefined,
undefined);


/* harmony default export */__webpack_exports__["default"]=__vue_component__;


/***/},

/***/"./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=template&id=4cc49487&":




function node_modulesVueLoaderLibLoadersTemplateLoaderJsNode_modulesVueLoaderLibIndexJsResourcesSrcViewsAppPagesPosVueVueTypeTemplateId4cc49487(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"render",function(){return render;});
/* harmony export (binding) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return staticRenderFns;});
var render=function render(){
var _vm=this;
var _h=_vm.$createElement;
var _c=_vm._self._c||_h;
return _c(
"div",
{staticClass:"pos_page"},
[
_c(
"div",
{
staticClass:
"container-fluid p-0 app-admin-wrap layout-sidebar-large clearfix",
attrs:{id:"pos"}},

[
_vm.isLoading?
_c("div",{
staticClass:"loading_page spinner spinner-primary mr-3"}):

_vm._e(),
_vm._v(" "),
!_vm.isLoading?
_c(
"b-row",
[
_c(
"b-col",
{attrs:{md:"6"}},
[
_c(
"b-card",
{staticClass:"card-order",attrs:{"no-body":""}},
[
_c("div",{staticClass:"main-header"},[
_c(
"div",
{staticClass:"logo"},
[
_c(
"router-link",
{attrs:{to:"/app/dashboard"}},
[
_c("img",{
attrs:{
src:"/images/"+_vm.currentUser.logo,
alt:"",
width:"84",
height:"60"}})])],





1),

_vm._v(" "),
_c("div",{staticClass:"mx-auto"}),
_vm._v(" "),
_c("div",{staticClass:"header-part-right"},[
_c("i",{
staticClass:
"i-Full-Screen header-icon d-none  d-sm-inline-block",
on:{click:_vm.handleFullScreen}}),

_vm._v(" "),
_c(
"div",
{staticClass:"dropdown"},
[
_c(
"b-dropdown",
{
staticClass:"m-md-2",
attrs:{
id:"dropdown",
text:"Dropdown Button",
"toggle-class":"text-decoration-none",
"no-caret":"",
right:"",
variant:"link"}},


[
_c(
"template",
{slot:"button-content"},
[
_c("i",{
staticClass:"i-Globe  header-icon",
attrs:{
role:"button",
id:"dropdownMenuButton",
"data-toggle":"dropdown",
"aria-haspopup":"true",
"aria-expanded":"false"}})]),




_vm._v(" "),
_c(
"vue-perfect-scrollbar",
{
ref:"myData",
staticClass:
"dropdown-menu-left rtl-ps-none notification-dropdown ps scroll",
attrs:{
settings:{
suppressScrollX:true,
wheelPropagation:false}}},



[
_c(
"div",
{staticClass:"menu-icon-grid"},
[
_c(
"a",
{
on:{
click:function click($event){
return _vm.SetLocal("en");
}}},


[
_c("i",{
staticClass:
"flag-icon flag-icon-us",
attrs:{title:"en"}}),

_vm._v(
"\n                                                En\n                                            ")]),



_vm._v(" "),
_c(
"a",
{
on:{
click:function click($event){
return _vm.SetLocal("ar");
}}},


[
_c("i",{
staticClass:
"flag-icon flag-icon-sa",
attrs:{title:"sa"}}),

_vm._v(" "),
_c(
"span",
{
staticClass:"title-lang"},

[_vm._v("Ar")])])])])],








2)],


1),

_vm._v(" "),
_c(
"div",
{staticClass:"dropdown"},
[
_c(
"b-dropdown",
{
staticClass:
"m-md-2 user col align-self-end",
attrs:{
id:"dropdown-1",
text:"Dropdown Button",
"toggle-class":"text-decoration-none",
"no-caret":"",
variant:"link",
right:""}},


[
_c(
"template",
{slot:"button-content"},
[
_c("img",{
attrs:{
src:
"/images/avatar/"+
_vm.currentUser.avatar,
id:"userDropdown",
alt:"",
"data-toggle":"dropdown",
"aria-haspopup":"true",
"aria-expanded":"false"}})]),




_vm._v(" "),
_c(
"div",
{
staticClass:"dropdown-menu-left",
attrs:{
"aria-labelledby":"userDropdown"}},


[
_c(
"div",
{staticClass:"dropdown-header"},
[
_c("i",{
staticClass:"i-Lock-User mr-1"}),

_vm._v(" "),
_c("span",[
_vm._v(
_vm._s(
_vm.currentUser.username))])]),





_vm._v(" "),
_c(
"router-link",
{
staticClass:"dropdown-item",
attrs:{to:"/app/profile"}},

[
_vm._v(
_vm._s(_vm.$t("profil"))+
"\n                                        ")]),



_vm._v(" "),
_vm.currentUserPermissions&&
_vm.currentUserPermissions.includes(
"setting_system")?

_c(
"router-link",
{
staticClass:"dropdown-item",
attrs:{
to:
"/app/settings/System_settings"}},


[
_vm._v(
_vm._s(_vm.$t("Settings"))+
"\n                                        ")]):



_vm._e(),
_vm._v(" "),
_c(
"a",
{
staticClass:"dropdown-item",
attrs:{href:"#"},
on:{
click:function click($event){
$event.preventDefault();
return _vm.logoutUser.apply(
null,
arguments);

}}},


[_vm._v(_vm._s(_vm.$t("logout")))])],


1)],


2)],


1)])]),



_vm._v(" "),
_c(
"validation-observer",
{ref:"create_pos"},
[
_c(
"b-form",
{
on:{
submit:function submit($event){
$event.preventDefault();
return _vm.Submit_Pos.apply(
null,
arguments);

}}},


[
_c(
"b-card-body",
[
_c(
"b-row",
[
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Customer",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-input-group",
{
staticClass:
"input-customer"},

[
_c("v-select",{
staticClass:
"w-100",
class:{
"is-invalid":!!errors.length},

attrs:{
state:errors[0]?
false:
valid?
true:
null,
reduce:function reduce(
label)
{
return label.value;
},
placeholder:_vm.$t(
"Choose_Customer"),

options:_vm.clients.map(
function(
clients)
{
return {
label:
clients.name,
value:
clients.id};

})},


model:{
value:
_vm.sale.
client_id,
callback:function callback(
$$v)
{
_vm.$set(
_vm.sale,
"client_id",
$$v);

},
expression:
"sale.client_id"}}),


_vm._v(" "),
_c(
"b-input-group-append",
[
_c(
"b-button",
{
attrs:{
variant:
"primary"},

on:{
click:function click(
$event)
{
return _vm.New_Client();
}}},


[
_c("span",[
_c("i",{
staticClass:
"i-Add-User"})])])],





1)],


1);

}}],


null,
false,
3094842288)})],



1),

_vm._v(" "),
_vm.isOnlineUser?_c(
"b-col",
{
staticClass:"mt-2",
attrs:{
lg:"12",
md:"12",
sm:"12"}},

[
_c(
"b-form-group",
{attrs:{label:"موظفة الأونلاين"}},
[
_c("v-select",{
staticClass:"w-100",
attrs:{
reduce:function reduce(label){
return label.value;
},
placeholder:"اختار موظفة الأونلاين",
options:_vm.online_users.map(function(user){
return {
label:user.display_name||(user.firstname||user.lastname?((user.firstname||"")+" "+(user.lastname||"")).trim():user.username),
value:user.id};

})},
model:{
value:_vm.sale.online_user_id,
callback:function callback($$v){
_vm.$set(_vm.sale,"online_user_id",$$v);
},
expression:"sale.online_user_id"}})
],
1)
],
1):_vm._e(),

_vm._v(" "),
_c(
"b-col",
{
staticStyle:{display:"none"},
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"warehouse",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-form-group",
{
staticClass:"mt-2"},

[
_c("v-select",{
class:{
"is-invalid":!!errors.length},

attrs:{
state:errors[0]?
false:
valid?
true:
null,
disabled:
_vm.details.
length>0,
reduce:function reduce(
label)
{
return label.value;
},
placeholder:_vm.$t(
"Choose_Warehouse"),

options:_vm.warehouses.map(
function(
warehouses)
{
return {
label:
warehouses.name,
value:
warehouses.id};

})},


on:{
input:
_vm.Selected_Warehouse},

model:{
value:
_vm.sale.
warehouse_id,
callback:function callback(
$$v)
{
_vm.$set(
_vm.sale,
"warehouse_id",
$$v);

},
expression:
"sale.warehouse_id"}})],



1);

}}],


null,
false,
170070067)})],



1),

_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-3",
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c(
"b-dropdown",
{
attrs:{
variant:"primary",
text:_vm.$t(
_vm.typePosCurrent),

block:"",
"menu-class":"w-100"}},


[
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosCurrent==
"create_sale"},

on:{
click:function click(
$event)
{
return _vm.changeTypePos(
"create_sale");

}}},


[
_vm._v(
"\n                                                "+
_vm._s(
_vm.$t("CreateSale"))+

"\n                                            ")]),



_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
href:
"/app/sale_return/store"}},


[
_vm._v(
"\n                                                "+
_vm._s(
_vm.$t(
"CreateSaleReturn"))+


"\n                                            ")]),



_vm._v(" "),
_c("b-dropdown-divider"),
_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
href:
"/app/expenses/store"}},


[
_vm._v(
_vm._s(
_vm.$t(
"Create_Expense"))+


"\n                                            ")]),



_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
href:"/app/takes/store"}},


[
_vm._v(
_vm._s(
_vm.$t("CreateTakes"))+

"\n                                            ")])],




1)],


1),

_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-2",
attrs:{md:"12"}},

[
_c(
"div",
{staticClass:"pos-detail"},
[
_c(
"div",
{
staticClass:
"table-responsive"},

[
_c(
"table",
{
staticClass:
"table table-striped"},

[
_c("thead",[
_c("tr",[
_c(
"th",
{
attrs:{
scope:"col"}},


[
_vm._v(
_vm._s(
_vm.$t(
"ProductName")))]),





_vm._v(" "),
_c(
"th",
{
attrs:{
scope:"col"}},


[
_vm._v(
_vm._s(
_vm.$t(
"Price")))]),





_vm._v(" "),
_c(
"th",
{
staticClass:
"text-center",
attrs:{
scope:"col"}},


[
_vm._v(
_vm._s(
_vm.$t(
"Qty")))]),





_vm._v(" "),
_c(
"th",
{
staticClass:
"text-center",
attrs:{
scope:"col"}},


[
_vm._v(
_vm._s(
_vm.$t(
"Discount"))+


"\n                                                        ")]),



_vm._v(" "),
_c(
"th",
{
staticClass:
"text-center",
attrs:{
scope:"col"}},


[
_vm._v(
_vm._s(
_vm.$t(
"SubTotal"))+


"\n                                                        ")]),



_vm._v(" "),
_c(
"th",
{
staticClass:
"text-center",
attrs:{
scope:"col"}},


[
_c("i",{
staticClass:
"fa fa-trash"})])])]),





_vm._v(" "),
_c(
"tbody",
[
_vm.details.
length<=0?
_c("tr",[
_c(
"td",
{
attrs:{
colspan:
"5"}},


[
_vm._v(
_vm._s(
_vm.$t(
"NodataAvailable")))])]):






_vm._e(),
_vm._v(" "),
_vm._l(
_vm.details,
function(
detail,
index)
{
return _c(
"tr",
{
key:index},

[
_c("td",[
_c(
"span",
[
_vm._v(
_vm._s(
detail.code))]),




_vm._v(
" "),

_c(
"br"),

_vm._v(
" "),

_c(
"span",
{
staticClass:
"badge badge-primary"},

[
_vm._v(
_vm._s(
detail.name))]),




_vm._v(
" "),

_c(
"i",
{
staticClass:
"i-Edit",
on:{
click:function click(
$event)
{
return _vm.Modal_Update_Detail_ICON(
detail);

}}})]),




_vm._v(
" "),

_c("td",[
_vm._v(
_vm._s(
_vm.
currentUser.
currency)+

"\n                                                            "+
_vm._s(
_vm.formatNumber(
detail.Total_price,
2))+


"\n                                                        ")]),


_vm._v(
" "),

_c("td",[
_c(
"div",
{
staticClass:
"quantity"},

[
_c(
"b-input-group",
[
_c(
"b-input-group-prepend",
[
_c(
"span",
{
staticClass:
"btn btn-primary btn-sm",
on:{
click:function click(
$event)
{
return _vm.decrement(
detail,
detail.detail_id);

}}},


[
_vm._v(
"-")])]),





_vm._v(
" "),

_c(
"input",
{
directives:[
{
name:
"model",
rawName:
"v-model.number",
value:
detail.quantity,
expression:
"detail.quantity",
modifiers:{
number:true}}],



staticClass:
"form-control",
attrs:{
min:"1",
max:detail.current},
domProps:{
value:
detail.quantity},

on:{
keyup:function keyup(
$event)
{
return _vm.Verified_Qty(
detail,
detail.detail_id);

},
input:function input(
$event)
{
if(
$event.
target.
composing)
{
return;
}
_vm.$set(
detail,
"quantity",
_vm._n(
$event.
target.
value));
_vm.Verified_Qty(detail,detail.detail_id);

},
change:function change($event){
return _vm.Verified_Qty(detail,detail.detail_id);
},
blur:function blur(
$event)
{
_vm.$forceUpdate();
return _vm.Verified_Qty(detail,detail.detail_id);
}}}),



_vm._v(
" "),

_c(
"b-input-group-append",
[
_c(
"span",
{
staticClass:
"btn btn-primary btn-sm",
on:{
click:function click(
$event)
{
return _vm.increment(
detail.detail_id);

}}},


[
_vm._v(
"+")])])],






1)],


1)]),


_vm._v(
" "),

_c("td",[
_c(
"div",
{
staticClass:
"quantity"},

[
_c(
"b-input-group",
[
_c(
"b-input-group-prepend",
[
_c(
"span",
{
staticClass:
"btn btn-primary btn-sm",
on:{
click:function click(
$event)
{
return _vm.decrement_discount(
detail,
detail.detail_id);

}}},


[
_vm._v(
"-")])]),





_vm._v(
" "),

_c(
"input",
{
directives:[
{
name:
"model",
rawName:
"v-model.number",
value:
detail.extra_discount,
expression:
"detail.extra_discount",
modifiers:{
number:true}}],



staticClass:
"form-control",
domProps:{
value:
detail.extra_discount},

on:{
keyup:function keyup(
$event)
{
return _vm.Verified_Extra_Discount(
detail,
detail.detail_id);

},
input:function input(
$event)
{
if(
$event.
target.
composing)
{
return;
}
_vm.$set(
detail,
"extra_discount",
_vm._n(
$event.
target.
value));


},
blur:function blur(
$event)
{
return _vm.$forceUpdate();
}}}),



_vm._v(
" "),

_c(
"b-input-group-append",
[
_c(
"span",
{
staticClass:
"btn btn-primary btn-sm",
on:{
click:function click(
$event)
{
return _vm.increment_discount(
detail.detail_id);

}}},


[
_vm._v(
"+")])])],






1)],


1)]),


_vm._v(
" "),

_c(
"td",
{
staticClass:
"text-center"},

[
_vm._v(
_vm._s(
_vm.
currentUser.
currency)+

"\n                                                            "+
_vm._s(
_vm.formatNumber(
detail.subtotal,
2))+


"\n                                                        ")]),



_vm._v(
" "),

_c("td",[
_c(
"a",
{
attrs:{
title:
"Delete"},

on:{
click:function click(
$event)
{
return _vm.delete_Product_Detail(
detail.detail_id);

}}},


[
_c(
"i",
{
staticClass:
"i-Close-Window text-25 text-danger"})])])]);







})],


2)])])])])],










1),

_vm._v(" "),
_c(
"div",
{staticClass:"footer_panel"},
[
_c(
"b-row",
[
_c(
"b-col",
{attrs:{md:"12"}},
[
_c(
"div",
{
staticClass:"grandtotal"},

[
_c("span",[
_vm._v(
_vm._s(
_vm.$t("Total"))+

" : "+
_vm._s(
_vm.currentUser.
currency)+

"\n                                                    "+
_vm._s(
_vm.formatNumber(
_vm.GrandTotal,
2)))])])]),








_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"4",
md:"4",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Order Tax",
rules:{
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Tax"),

append:"%"}},


[
_c(
"b-input-group",
{
attrs:{
append:
"%"}},


[
_c(
"b-form-input",
{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"OrderTax-feedback",
label:
"Order Tax"},

on:{
keyup:function keyup(
$event)
{
return _vm.keyup_OrderTax();
}},

model:{
value:
_vm.
sale.
tax_rate,
callback:function callback(
$$v)
{
_vm.$set(
_vm.sale,
"tax_rate",
_vm._n(
$$v));


},
expression:
"sale.tax_rate"}})],




1),

_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"OrderTax-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                                                                ")])],




1)];


}}],


null,
false,
2975764456)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"4",
md:"4",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Discount",
rules:{
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"discount_order"),

append:"%"}},


[
_c(
"b-input-group",
{
attrs:{
append:
_vm.
currentUser.
currency}},


[
_c(
"b-form-input",
{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Discount-feedback",
label:
"Discount"},

on:{
keyup:function keyup(
$event)
{
return _vm.keyup_Discount();
}},

model:{
value:
_vm.
sale.
discount,
callback:function callback(
$$v)
{
_vm.$set(
_vm.sale,
"discount",
_vm._n(
$$v));


},
expression:
"sale.discount"}})],




1),

_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Discount-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                    ")])],




1)];


}}],


null,
false,
2675922800)})],



1),

_vm._v(" "),
_vm.typePosCurrent===
"create_sale_online"?
_c(
"b-col",
{
attrs:{
lg:"4",
md:"4",
sm:"12"}},


[
_c(
"validation-provider",
{
attrs:{
name:"Shipping",
rules:{
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Shipping")}},



[
_c(
"b-input-group",
{
attrs:{
append:
_vm.
currentUser.
currency}},


[
_c(
"b-form-input",
{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Shipping-feedback",
label:
"Shipping"},

on:{
keyup:function keyup(
$event)
{
return _vm.keyup_Shipping();
}},

model:{
value:
_vm.
sale.
shipping,
callback:function callback(
$$v)
{
_vm.$set(
_vm.sale,
"shipping",
_vm._n(
$$v));


},
expression:
"sale.shipping"}})],




1),

_vm._v(
" "),

_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Shipping-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                    ")])],




1)];


}}],


null,
false,
2659513244)})],




1):

_vm._e(),
_vm._v(" "),
_c(
"b-col",
{
attrs:{md:"6",sm:"12"}},

[
_c(
"b-button",
{
attrs:{
variant:
"primary ripple  btn-block mt-1"},

on:{
click:function click(
$event)
{
return _vm.Reset_Pos();
}}},


[
_c("i",{
staticClass:"i-Power-2"}),

_vm._v(
"\n                                                "+
_vm._s(
_vm.$t("Reset"))+

"\n                                            ")])],




1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{md:"6",sm:"12"}},

[
_c(
"b-button",
{
attrs:{
type:"submit",
disabled:_vm.isOnlineEmployeeRequired,
variant:
"primary ripple mt-1  btn-block"}},


[
_c("i",{
staticClass:
"i-Checkout"}),

_vm._v(
"\n                                                "+
_vm._s(
_vm.$t("payNow"))+

"\n                                            ")])],




1)],


1)],


1)],


1)],


1)],


1),

_vm._v(" "),
_c(
"validation-observer",
{ref:"Update_Detail"},
[
_c(
"b-modal",
{
attrs:{
"no-close-on-backdrop":true,
scrollable:"",
"hide-footer":"",
size:"md",
id:"form_Update_Detail",
title:_vm.detail.name}},


[
_c(
"b-form",
{
on:{
submit:function submit($event){
$event.preventDefault();
return _vm.submit_Update_Detail.apply(
null,
arguments);

}}},


[
_c(
"b-row",
[
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Product Price",
rules:{
required:true,
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"ProductPrice"),

id:
"Price-input"}},


[
_c(
"b-form-input",
{
attrs:{
label:
"Product Price",
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Price-feedback"},

model:{
value:
_vm.detail.
Unit_price,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"Unit_price",
$$v);

},
expression:
"detail.Unit_price"}}),



_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Price-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                ")])],




1)];


}}],


null,
false,
2589241631)})],



1),

_vm._v(" "),
_c(
"b-col",
{
staticStyle:{display:"none"},
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Tax Method",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"TaxMethod")}},



[
_c("v-select",{
class:{
"is-invalid":!!errors.length},

attrs:{
state:errors[0]?
false:
valid?
true:
null,
reduce:function reduce(
label)
{
return label.value;
},
placeholder:_vm.$t(
"Choose_Method"),

options:[
{
label:
"Exclusive",
value:"1"},

{
label:
"Inclusive",
value:"2"}]},



model:{
value:
_vm.detail.
tax_method,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"tax_method",
$$v);

},
expression:
"detail.tax_method"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
[
_vm._v(
_vm._s(
errors[0]))])],





1);

}}],


null,
false,
598506213)})],



1),

_vm._v(" "),
_c(
"b-col",
{
staticStyle:{display:"none"},
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Tax",
rules:{
required:true,
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Tax")}},



[
_c(
"b-input-group",
{
attrs:{
append:"%"}},


[
_c(
"b-form-input",
{
attrs:{
label:
"Tax",
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Tax-feedback"},

model:{
value:
_vm.
detail.
tax_percent,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"tax_percent",
$$v);

},
expression:
"detail.tax_percent"}})],




1),

_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Tax-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                ")])],




1)];


}}],


null,
false,
2277585705)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Discount Method",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Discount_Method")}},



[
_c("v-select",{
class:{
"is-invalid":!!errors.length},

attrs:{
reduce:function reduce(
label)
{
return label.value;
},
placeholder:_vm.$t(
"Choose_Method"),

state:errors[0]?
false:
valid?
true:
null,
options:[
{
label:
"Percent %",
value:"1"},

{
label:
"Fixed",
value:"2"}]},



model:{
value:
_vm.detail.
discount_Method,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"discount_Method",
$$v);

},
expression:
"detail.discount_Method"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
[
_vm._v(
_vm._s(
errors[0]))])],





1);

}}],


null,
false,
818101000)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Discount Rate",
rules:{
required:true,
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Discount")}},



[
_c(
"b-form-input",
{
attrs:{
label:
"Discount",
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Discount-feedback"},

model:{
value:
_vm.detail.
discount,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"discount",
$$v);

},
expression:
"detail.discount"}}),



_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Discount-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                ")])],




1)];


}}],


null,
false,
440200891)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Unit Sale",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"UnitSale")}},



[
_c("v-select",{
class:{
"is-invalid":!!errors.length},

attrs:{
state:errors[0]?
false:
valid?
true:
null,
placeholder:_vm.$t(
"Choose_Unit_Sale"),

reduce:function reduce(
label)
{
return label.value;
},
options:_vm.units.map(
function(
units)
{
return {
label:
units.name,
value:
units.id};

})},


model:{
value:
_vm.detail.
sale_unit_id,
callback:function callback(
$$v)
{
_vm.$set(
_vm.detail,
"sale_unit_id",
$$v);

},
expression:
"detail.sale_unit_id"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
[
_vm._v(
_vm._s(
errors[0]))])],





1);

}}],


null,
false,
1152733391)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"12"}},
[
_c(
"b-form-group",
[
_c(
"b-button",
{
attrs:{
variant:"primary",
type:"submit"}},


[
_vm._v(
_vm._s(_vm.$t("submit")))])],




1)],


1)],


1)],


1)],


1)],


1)],


1)],


1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6"}},
[
_vm.offlineOrders.length&&_vm.onLine?
_c(
"b-alert",
{attrs:{show:"",variant:"warning"}},
[
_c(
"a",
{
staticClass:"alert-link",
attrs:{href:"#"},
on:{click:_vm.submit_offline_orders}},

[
_vm._v(
_vm._s(_vm.$t("Submit_Offline_Orders")))])]):





_vm._e(),
_vm._v(" "),
_c(
"b-card",
{staticClass:"list-grid"},
[
_c(
"b-row",
[
_c("b-col",{attrs:{md:"3"}},[
_c(
"button",
{
directives:[
{
name:"b-toggle",
rawName:"v-b-toggle.sidebar-category",
modifiers:{"sidebar-category":true}}],


staticClass:"btn btn-info mt-1 btn-block"},

[
_c("i",{
staticClass:"i-Folder-Archive"}),

_vm._v(
"\n                                "+
_vm._s(_vm.$t("Categories"))+
"\n                            ")])]),




_vm._v(" "),
_c("b-col",{attrs:{md:"3"}},[
_c(
"button",
{
directives:[
{
name:"b-toggle",
rawName:
"v-b-toggle.sidebar-sub_category",
modifiers:{
"sidebar-sub_category":true}}],



staticClass:"btn btn-info mt-1 btn-block"},

[
_c("i",{
staticClass:"i-Folder-Organizing"}),

_vm._v(
"\n                                "+
_vm._s(_vm.$t("SubCategories"))+
"\n                            ")])]),




_vm._v(" "),
_c("b-col",{attrs:{md:"3"}},[
_c(
"button",
{
directives:[
{
name:"b-toggle",
rawName:
"v-b-toggle.sidebar-sub_sub_category",
modifiers:{
"sidebar-sub_sub_category":true}}],



staticClass:
"btn px-0 btn-info mt-1 btn-block"},

[
_c("i",{
staticClass:"i-Box-withFolders"}),

_vm._v(
"\n                                "+
_vm._s(_vm.$t("SubSubCategories"))+
"\n                            ")])]),




_vm._v(" "),
_c("b-col",{attrs:{md:"3"}},[
_c(
"button",
{
directives:[
{
name:"b-toggle",
rawName:"v-b-toggle.sidebar-brand",
modifiers:{"sidebar-brand":true}}],


staticClass:
"btn btn-success mt-1 btn-block"},

[
_c("i",{staticClass:"i-Library"}),
_vm._v(
"\n                                "+
_vm._s(_vm.$t("ListofBrand"))+
"\n                            ")])]),




_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-2 mb-2",
attrs:{md:"12"}},

[
_c("autocomplete",{
ref:"autocomplete",
attrs:{
search:_vm.search,
placeholder:_vm.$t(
"Scan_Search_Product_by_Code_Name"),

"aria-label":"Search for a Product",
"get-result-value":_vm.getResultValue,
"debounce-time":1000},

on:{submit:_vm.Submit_SearchProduct}})],


1),

_vm._v(" "),
_c(
"b-col",
{attrs:{lg:"10",md:"10",sm:"12"}},
[
_c(
"b-dropdown",
{
attrs:{
variant:"primary",
text:_vm.$t(_vm.typePosProductFilter),
block:"",
"menu-class":"w-100"}},


[
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosProductFilter==
"no_filter"},

on:{
click:function click($event){
return _vm.changeTypePosProductFilter(
"no_filter");

}}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("no_filter"))+
"\n                                ")]),



_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosProductFilter=="Qty"},

on:{
click:function click($event){
return _vm.changeTypePosProductFilter(
"Qty");

}}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Qty"))+
"\n                                ")]),



_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosProductFilter==
"Price"},

on:{
click:function click($event){
return _vm.changeTypePosProductFilter(
"Price");

}}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Price"))+
"\n                                ")])],




1)],


1),

_vm._v(" "),
_vm.typePosProductFilter!="no_filter"?
_c(
"b-col",
{attrs:{lg:"2",md:"2",sm:"12"}},
[
_c(
"b-dropdown",
{
attrs:{
variant:"primary",
text:_vm.$t(
_vm.typePosProductFilterSort),

block:"",
"menu-class":"w-100"}},


[
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosProductFilterSort==
"Highest"},

on:{
click:function click($event){
return _vm.changeTypePosProductFilterSort(
"Highest");

}}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Highest"))+
"\n                                ")]),



_vm._v(" "),
_c(
"b-dropdown-item",
{
attrs:{
active:
_vm.typePosProductFilterSort==
"Lowest"},

on:{
click:function click($event){
return _vm.changeTypePosProductFilterSort(
"Lowest");

}}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Lowest"))+
"\n                                ")])],




1)],


1):

_vm._e(),
_vm._v(" "),
_c(
"div",
{
staticClass:
"col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"},

_vm._l(_vm.products,function(product){
return _c(
"div",
{
staticClass:
"card o-hidden bd-highlight m-1",
on:{
click:function click($event){
return _vm.Check_Product_Exist(
product,
product.id);

}}},


[
_c(
"div",
{
staticClass:"list-thumb d-flex",
staticStyle:{"padding-top":"20px"}},

[
_c("img",{
attrs:{
alt:"",
src:
"/images/products/"+
product.image}})]),




_vm._v(" "),
_c(
"div",
{
staticClass:
"flex-grow-1 d-flex align-items-end row m-0",
style:
"border-bottom: 10px solid "+
product.Variant_Color},

[
_c(
"div",
{
staticClass:
"card-body text-center p-0 align-self-end py-1 d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{
staticClass:
"w-40 w-sm-100 item-title text-center px-3 py-1"},

[
_vm._v(
"\n                                            "+
_vm._s(product.name)+
"\n                                        ")]),



_vm._v(" "),
_c(
"p",
{
staticClass:
"m-0 text-muted text-small w-15 w-sm-100 d-none d-lg-block item-badges",
staticStyle:{
left:"-1px",
top:"0px",
right:"-1px"}},


[
_c(
"span",
{
staticClass:"badge ",
staticStyle:{
display:"block",
color:"#fff",
background:"#3b3a3e",
"font-size":"80%",
padding:"6px"}},


[
_vm._v(
_vm._s(
_vm.formatNumber(
product.qte_sale,
2))+


" "+
_vm._s(
product.unitSale))])]),






_vm._v(" "),
_c(
"span",
{
staticClass:
"badge badge-primary w-15 w-sm-100 m-0 col-12",
staticStyle:{
"font-size":"90%",
padding:"0.4rem"}},


[
_vm._v(
_vm._s(
_vm.currentUser.currency)+

"\n                                            "+
_vm._s(
_vm.formatNumber(
product.Net_price,
2)))])])])]);











}),
0)],


1),

_vm._v(" "),
_c(
"b-row",
[
_c(
"b-col",
{staticClass:"mt-4",attrs:{md:"12"}},
[
_c(
"b-pagination",
{
staticClass:
"my-0 gull-pagination align-items-center",
attrs:{
"total-rows":_vm.product_totalRows,
"per-page":_vm.product_perPage,
align:"center",
"first-text":"",
"last-text":""},

on:{change:_vm.Product_onPageChanged},
model:{
value:_vm.product_currentPage,
callback:function callback($$v){
_vm.product_currentPage=$$v;
},
expression:"product_currentPage"}},


[
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"prev-text"},
slot:"prev-text"},

[
_c("i",{
staticClass:"i-Arrow-Left text-40"})]),



_vm._v(" "),
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"next-text"},
slot:"next-text"},

[
_c("i",{
staticClass:"i-Arrow-Right text-40"})])])],






1)],


1)],


1)],


1),

_vm._v(" "),
_c(
"b-sidebar",
{
attrs:{
id:"sidebar-brand",
title:_vm.$t("ListofBrand"),
"bg-variant":"white",
right:"",
shadow:""}},


[
_c(
"div",
{staticClass:"px-3 py-2"},
[
_c("b-row",[
_c(
"div",
{
staticClass:
"col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"},

[
_c(
"div",
{
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":_vm.brand_id==""},

on:{
click:function click($event){
return _vm.GetAllBrands();
}}},


[
_c(
"div",
{staticClass:"list-thumb d-flex"},
[
_c("img",{
staticStyle:{padding:"10px"},
attrs:{
alt:"",
src:"/images/brands.png"}})]),




_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(_vm.$t("All_Brand")))])])])]),









_vm._v(" "),
_vm._l(_vm.paginated_Brands,function(brand){
return _c(
"div",
{
key:brand.id,
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":
brand.id===_vm.brand_id},

on:{
click:function click($event){
return _vm.Products_by_Brands(
brand.id);

}}},


[
_c("img",{
attrs:{
alt:"",
src:"/images/brands/"+brand.image}}),


_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[_vm._v(_vm._s(brand.name))])])])]);







})],

2)]),


_vm._v(" "),
_c(
"b-row",
[
_c(
"b-col",
{staticClass:"mt-4",attrs:{md:"12"}},
[
_c(
"b-pagination",
{
staticClass:
"my-0 gull-pagination align-items-center",
attrs:{
"total-rows":_vm.brand_totalRows,
"per-page":_vm.brand_perPage,
align:"center",
"first-text":"",
"last-text":""},

on:{change:_vm.BrandonPageChanged},
model:{
value:_vm.brand_currentPage,
callback:function callback($$v){
_vm.brand_currentPage=$$v;
},
expression:"brand_currentPage"}},


[
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"prev-text"},
slot:"prev-text"},

[
_c("i",{
staticClass:"i-Arrow-Left text-40"})]),



_vm._v(" "),
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"next-text"},
slot:"next-text"},

[
_c("i",{
staticClass:"i-Arrow-Right text-40"})])])],






1)],


1)],


1)]),



_vm._v(" "),
_c(
"b-sidebar",
{
attrs:{
id:"sidebar-category",
title:_vm.$t("Categories"),
"bg-variant":"white",
right:"",
shadow:""}},


[
_c(
"div",
{staticClass:"px-3 py-2"},
[
_c("b-row",[
_c(
"div",
{
staticClass:
"col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"},

[
_c(
"div",
{
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":_vm.category_id==""},

on:{
click:function click($event){
return _vm.getAllCategory();
}}},


[
_c(
"div",
{staticClass:"list-thumb d-flex"},
[
_c("img",{
staticStyle:{padding:"10px"},
attrs:{
alt:"",
src:"/images/boxes.png"}})]),




_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(_vm.$t("All_Category")))])])])]),









_vm._v(" "),
_vm._l(_vm.paginated_Category,function(
category)
{
return _c(
"div",
{
key:category.id,
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":
category.id===_vm.category_id},

on:{
click:function click($event){
return _vm.Products_by_Category(
category.id);

}}},


[
_c("img",{
attrs:{
alt:"",
src:"/images/no-image.png"}}),


_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[_vm._v(_vm._s(category.name))])])])]);







})],

2)]),


_vm._v(" "),
_c(
"b-row",
[
_c(
"b-col",
{staticClass:"mt-4",attrs:{md:"12"}},
[
_c(
"b-pagination",
{
staticClass:
"my-0 gull-pagination align-items-center",
attrs:{
"total-rows":_vm.category_totalRows,
"per-page":_vm.category_perPage,
align:"center",
"first-text":"",
"last-text":""},

on:{
change:_vm.Category_onPageChanged},

model:{
value:_vm.category_currentPage,
callback:function callback($$v){
_vm.category_currentPage=$$v;
},
expression:"category_currentPage"}},


[
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"prev-text"},
slot:"prev-text"},

[
_c("i",{
staticClass:"i-Arrow-Left text-40"})]),



_vm._v(" "),
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"next-text"},
slot:"next-text"},

[
_c("i",{
staticClass:"i-Arrow-Right text-40"})])])],






1)],


1)],


1)]),



_vm._v(" "),
_c(
"b-sidebar",
{
attrs:{
id:"sidebar-sub_category",
title:_vm.$t("SubCategories"),
"bg-variant":"white",
right:"",
shadow:""}},


[
_c(
"div",
{staticClass:"px-3 py-2"},
[
_c("b-row",[
_c(
"div",
{
staticClass:
"col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"},

[
_c(
"div",
{
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":_vm.sub_category_id==""},

on:{
click:function click($event){
return _vm.getAllSubCategory();
}}},


[
_c(
"div",
{staticClass:"list-thumb d-flex"},
[
_c("img",{
staticStyle:{padding:"10px"},
attrs:{
alt:"",
src:"/images/boxes.png"}})]),




_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(
_vm.$t("All_SubCategory")))])])])]),










_vm._v(" "),
_vm._l(_vm.paginated_SubCategory,function(
sub_category)
{
return _c(
"div",
{
key:sub_category.id,
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":
sub_category.id===
_vm.sub_category_id},

on:{
click:function click($event){
return _vm.Products_by_SubCategory(
sub_category.id);

}}},


[
_c("img",{
attrs:{
alt:"",
src:"/images/no-image.png"}}),


_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(sub_category.name))])])])]);









})],

2)]),


_vm._v(" "),
_c(
"b-row",
[
_c(
"b-col",
{staticClass:"mt-4",attrs:{md:"12"}},
[
_c(
"b-pagination",
{
staticClass:
"my-0 gull-pagination align-items-center",
attrs:{
"total-rows":
_vm.sub_category_totalRows,
"per-page":_vm.sub_category_perPage,
align:"center",
"first-text":"",
"last-text":""},

on:{
change:_vm.SubCategory_onPageChanged},

model:{
value:_vm.sub_category_currentPage,
callback:function callback($$v){
_vm.sub_category_currentPage=$$v;
},
expression:"sub_category_currentPage"}},


[
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"prev-text"},
slot:"prev-text"},

[
_c("i",{
staticClass:"i-Arrow-Left text-40"})]),



_vm._v(" "),
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"next-text"},
slot:"next-text"},

[
_c("i",{
staticClass:"i-Arrow-Right text-40"})])])],






1)],


1)],


1)]),



_vm._v(" "),
_c(
"b-sidebar",
{
attrs:{
id:"sidebar-sub_sub_category",
title:_vm.$t("SubSubCategories"),
"bg-variant":"white",
right:"",
shadow:""}},


[
_c(
"div",
{staticClass:"px-3 py-2"},
[
_c("b-row",[
_c(
"div",
{
staticClass:
"col-md-12 d-flex flex-row flex-wrap bd-highlight list-item mt-2"},

[
_c(
"div",
{
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":
_vm.sub_sub_category_id==""},

on:{
click:function click($event){
return _vm.getAllSubSubCategory();
}}},


[
_c(
"div",
{staticClass:"list-thumb d-flex"},
[
_c("img",{
staticStyle:{padding:"10px"},
attrs:{
alt:"",
src:"/images/boxes.png"}})]),




_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(
_vm.$t("SubSubCategories")))])])])]),










_vm._v(" "),
_vm._l(_vm.paginated_SubSubCategory,function(
sub_sub_category)
{
return _c(
"div",
{
key:sub_sub_category.id,
staticClass:
"card o-hidden bd-highlight m-1",
class:{
"brand-Active":
sub_sub_category.id===
_vm.sub_sub_category_id},

on:{
click:function click($event){
return _vm.Products_by_SubSubCategory(
sub_sub_category.id);

}}},


[
_c("img",{
attrs:{
alt:"",
src:"/images/no-image.png"}}),


_vm._v(" "),
_c(
"div",
{staticClass:"flex-grow-1 d-bock"},
[
_c(
"div",
{
staticClass:
"card-body align-self-center d-flex flex-column justify-content-between align-items-lg-center"},

[
_c(
"div",
{staticClass:"item-title"},
[
_vm._v(
_vm._s(
sub_sub_category.name))])])])]);










})],

2)]),


_vm._v(" "),
_c(
"b-row",
[
_c(
"b-col",
{staticClass:"mt-4",attrs:{md:"12"}},
[
_c(
"b-pagination",
{
staticClass:
"my-0 gull-pagination align-items-center",
attrs:{
"total-rows":
_vm.sub_sub_category_totalRows,
"per-page":
_vm.sub_sub_category_perPage,
align:"center",
"first-text":"",
"last-text":""},

on:{
change:_vm.SubSubCategory_onPageChanged},

model:{
value:_vm.sub_sub_category_currentPage,
callback:function callback($$v){
_vm.sub_sub_category_currentPage=$$v;
},
expression:
"sub_sub_category_currentPage"}},


[
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"prev-text"},
slot:"prev-text"},

[
_c("i",{
staticClass:"i-Arrow-Left text-40"})]),



_vm._v(" "),
_c(
"p",
{
staticClass:"list-arrow m-0",
attrs:{slot:"next-text"},
slot:"next-text"},

[
_c("i",{
staticClass:"i-Arrow-Right text-40"})])])],






1)],


1)],


1)]),



_vm._v(" "),
_c(
"b-modal",
{
attrs:{
"no-close-on-backdrop":true,
scrollable:"",
"hide-footer":"",
size:"sm",
id:"Show_invoice",
title:_vm.$t("Invoice_POS")}},


[
_c("div",{attrs:{id:"invoice-POS"}},[
_c(
"div",
{
staticStyle:{
"max-width":"400px",
margin:"0px auto",
direction:"rtl"}},


[
_c(
"div",
{
staticClass:"info",
staticStyle:{"text-align":"center"}},

[
_c("img",{
staticStyle:{"margin-bottom":"5px"},
attrs:{
src:"/images/logo_black.png",
alt:"",
width:"200",
height:"150"}}),


_vm._v(" "),
_c(
"h6",
{
staticClass:"text-center",
staticStyle:{"font-size":"15px"}},

[
_vm._v(
"\n                                "+
_vm._s(
_vm.invoice_pos.setting.CompanyAdress))]),




_vm._v(" "),
_c(
"p",
{staticStyle:{"font-size":"16px"}},
[
_vm._v(
_vm._s(_vm.$t("Phone"))+
" : "+
_vm._s(
_vm.invoice_pos.setting.CompanyPhone)),


_c("br")]),


_vm._v(" "),
_c("hr",{
staticStyle:{
"margin-top":"0",
"margin-bottom":"0"}}),


_vm._v(" "),
_c(
"p",
{staticStyle:{"font-size":"16px"}},
[
_vm._v(
" "+
_vm._s(_vm.$t("date"))+
" : "+
_vm._s(_vm.invoice_pos.sale.date)),

_c("br"),
_vm._v(
"\n                                "+
_vm._s(_vm.$t("Customer"))+
" : "+
_vm._s(_vm.invoice_pos.sale.client_name)),

_c("br"),
_vm._v(
"\n                                "+
_vm._s(_vm.$t("Cashier"))+
" : "+
_vm._s(_vm.currentUser.username)),

_c("br")])]),




_vm._v(" "),
_c(
"table",
{
staticClass:"table_data",
staticStyle:{
border:"1px solid black",
"border-collapse":"collapse",
width:"100%"}},


[
_c("thead",[
_c(
"tr",
{staticStyle:{background:"#eee"}},
[
_c(
"th",
{
staticStyle:{
"text-align":"center",
border:"1px solid"},

attrs:{colspan:"3"}},

[
_vm._v(
_vm._s(_vm.$t("item"))+
"\n                                ")]),



_vm._v(" "),
_c(
"th",
{
staticStyle:{
"text-align":"center",
border:"1px solid"}},


[_vm._v(_vm._s(_vm.$t("Qty")))]),

_vm._v(" "),
_c(
"th",
{
staticStyle:{
"text-align":"center",
border:"1px solid"}},


[_vm._v(_vm._s(_vm.$t("UnitPrice")))]),

_vm._v(" "),
_c(
"th",
{
staticStyle:{
"text-align":"center",
border:"1px solid"}},


[_vm._v(_vm._s(_vm.$t("Discount")))]),

_vm._v(" "),
_c(
"th",
{
staticStyle:{
"text-align":"center",
border:"1px solid"}},


[_vm._v(_vm._s(_vm.$t("SubTotal")))])])]),




_vm._v(" "),
_c(
"tbody",
_vm._l(_vm.invoice_pos.details,function(
detail_invoice)
{
return _c("tr",[
_c(
"td",
{
staticStyle:{
border:"1px solid black",
"text-align":"start"},

attrs:{colspan:"3"}},

[
_c("span",[
_vm._v(
"\n                                            "+
_vm._s(detail_invoice.name)+
"\n                                            "),

_c("br")])]),



_vm._v(" "),
_c(
"td",
{
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(
_vm.formatNumber(
detail_invoice.quantity,
2))+


"\n                                    ")]),



_vm._v(" "),
_c(
"td",
{
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(
_vm.formatNumber(
detail_invoice.price,
2))+


"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(
_vm.formatNumber(
detail_invoice.extra_discount,
2))+


"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(
_vm.formatNumber(
detail_invoice.total,
2))+


"\n                                ")])]);




}),
0)]),



_vm._v(" "),
_c(
"table",
{
staticStyle:{
"margin-top":"25px",
"border-collapse":"collapse",
width:"100%"}},


[
_c("tbody",[
_c(
"tr",
{staticStyle:{"margin-top":"10px"}},
[
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black",
background:"rgb(238, 238, 238)"},

attrs:{colspan:"3"}},

[
_vm._v(
_vm._s(_vm.$t("discount_order"))+
"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.invoice_pos.symbol)+
" "+
_vm._s(
_vm.formatNumber(
_vm.invoice_pos.sale.discount,
2))+


"\n                                ")])]),





_vm._v(" "),
_vm.invoice_pos.sale.type_sale==="online"?
_c(
"tr",
{
staticStyle:{"margin-top":"10px"}},

[
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black",
background:"rgb(238, 238, 238)"},

attrs:{colspan:"3"}},

[
_vm._v(
_vm._s(_vm.$t("Shipping"))+
"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(
_vm.invoice_pos.symbol)+

" "+
_vm._s(
_vm.formatNumber(
_vm.invoice_pos.sale.
shipping,
2))+


"\n                                ")])]):





_vm._e(),
_vm._v(" "),
_c(
"tr",
{staticStyle:{"margin-top":"10px"}},
[
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black",
background:"rgb(238, 238, 238)"},

attrs:{colspan:"3"}},

[
_vm._v(
_vm._s(_vm.$t("Total"))+
"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.invoice_pos.symbol)+
" "+
_vm._s(
_vm.formatNumber(
_vm.invoice_pos.sale.
GrandTotal,
2))+


"\n                                ")])]),





_vm._v(" "),
_c(
"tr",
{
directives:[
{
name:"show",
rawName:"v-show",
value:
_vm.invoice_pos.sale.paid_amount<
_vm.invoice_pos.sale.GrandTotal,
expression:
"invoice_pos.sale.paid_amount < invoice_pos.sale.GrandTotal"}]},



[
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"},

attrs:{colspan:"3"}},

[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Paid"))+
"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.invoice_pos.symbol)+
" "+
_vm._s(
_vm.formatNumber(
_vm.invoice_pos.sale.
paid_amount,
2))+


"\n                                ")])]),





_vm._v(" "),
_c(
"tr",
{
directives:[
{
name:"show",
rawName:"v-show",
value:
_vm.invoice_pos.sale.paid_amount<
_vm.invoice_pos.sale.GrandTotal,
expression:
"invoice_pos.sale.paid_amount < invoice_pos.sale.GrandTotal"}]},



[
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"},

attrs:{colspan:"3"}},

[
_vm._v(
"\n                                    "+
_vm._s(_vm.$t("Due"))+
"\n                                ")]),



_vm._v(" "),
_c(
"td",
{
staticClass:"total",
staticStyle:{
"text-align":"center",
border:"1px solid black"}},


[
_vm._v(
"\n                                    "+
_vm._s(_vm.invoice_pos.symbol)+
" "+
_vm._s(
parseFloat(
_vm.invoice_pos.sale.
GrandTotal-
_vm.invoice_pos.sale.
paid_amount).
toFixed(2))+

"\n                                ")])])])]),








_vm._v(" "),
_c(
"div",
{
staticStyle:{"text-align":"center"},
attrs:{id:"legalcopy"}},

[
_c(
"p",
{
staticClass:"legal",
staticStyle:{"text-align":"center"}},

[
_c("strong",[
_vm._v(
_vm._s(
_vm.$t("Thank_you_for_your_business")))]),



_c("br"),
_c("br"),
_vm._v(" "),
_c("span",[
_vm._v(
"الرجاء الاحتفاظ بالوصل لغايات التبديل خلال 3 أيام من تاريخ الفاتورة")]),


_c("br")]),


_vm._v(" "),
_c(
"p",
{
staticClass:"legal",
staticStyle:{"text-align":"center"}},

[
_c("span",[
_vm._v(_vm._s(_vm.invoice_pos.sale.notes))])]),



_vm._v(" "),
_c(
"div",
{
staticStyle:{"text-align":"center"},
attrs:{id:"bar"}},

[
_c("barcode",{
staticClass:"barcode",
attrs:{
format:_vm.barcodeFormat,
value:_vm.invoice_pos.sale.Ref,
textmargin:"0",
fontoptions:"bold",
fontSize:"15",
height:"25",
width:"1"}})],



1)])])]),






_vm._v(" "),
_c(
"button",
{
staticClass:"btn btn-outline-primary",
on:{
click:function click($event){
return _vm.print_pos();
}}},


[
_c("i",{staticClass:"i-Billing"}),
_vm._v(
"\n                    "+
_vm._s(_vm.$t("print"))+
"\n                ")])]),





_vm._v(" "),
_c(
"validation-observer",
{ref:"Add_payment"},
[
_c(
"b-modal",
{
attrs:{
"no-close-on-backdrop":true,
scrollable:"",
"hide-footer":"",
size:"lg",
id:"Add_Payment",
title:_vm.$t("AddPayment")}},


[
_c(
"b-form",
{
on:{
submit:function submit($event){
$event.preventDefault();
return _vm.Submit_Payment.apply(
null,
arguments);

}}},


[
_c(
"b-row",
[
_c(
"b-col",
{attrs:{md:"6"}},
[
_c(
"b-row",
[
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Received Amount",
rules:{
required:true,
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Received_Amount")}},



[
_c(
"b-form-input",
{
attrs:{
label:
"Received_Amount",
placeholder:_vm.$t(
"Received_Amount"),

state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Received_Amount-feedback"},

on:{
keyup:function keyup(
$event)
{
return _vm.Verified_Received_Amount(
_vm.
payment.
received_amount);

}},

model:{
value:
_vm.
payment.
received_amount,
callback:function callback(
$$v)
{
_vm.$set(
_vm.payment,
"received_amount",
_vm._n(
$$v));


},
expression:
"payment.received_amount"}}),



_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Received_Amount-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                ")])],




1)];


}}],


null,
false,
633242667)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Paying Amount",
rules:{
required:true,
regex:/^\d*\.?\d*$/}},


scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(
validationContext)
{
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Paying_Amount")}},



[
_c(
"b-form-input",
{
attrs:{
label:
"Paying_Amount",
placeholder:_vm.$t(
"Paying_Amount"),

state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Paying_Amount-feedback"},

on:{
keyup:function keyup(
$event)
{
return _vm.Verified_paidAmount(
_vm.
payment.
amount);

}},

model:{
value:
_vm.
payment.
amount,
callback:function callback(
$$v)
{
_vm.$set(
_vm.payment,
"amount",
_vm._n(
$$v));


},
expression:
"payment.amount"}}),



_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Paying_Amount-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                ")])],




1)];


}}],


null,
false,
3313761952)})],



1),

_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("label",[
_vm._v(
_vm._s(_vm.$t("Change"))+
" :")]),


_vm._v(" "),
_c(
"p",
{
staticClass:"change_amount"},

[
_vm._v(
_vm._s(
parseFloat(
_vm.payment.
received_amount-
_vm.payment.amount).
toFixed(2)))])]),






_vm._v(" "),
_c(
"b-col",
{
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c("validation-provider",{
attrs:{
name:"Payment choice",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(ref){
var valid=ref.valid;
var errors=ref.errors;
return _c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"Paymentchoice")}},



[
_c("v-select",{
class:{
"is-invalid":!!errors.length},

attrs:{
state:errors[0]?
false:
valid?
true:
null,
reduce:function reduce(
label)
{
return label.value;
},
placeholder:_vm.$t(
"PleaseSelect"),

options:[
{
label:
"Cash",
value:
"Cash"},

{
label:
"credit card",
value:
"credit card"},

{
label:
"cheque",
value:
"cheque"},

{
label:
"Western Union",
value:
"Western Union"},

{
label:
"bank transfer",
value:
"bank transfer"},

{
label:
"other",
value:
"other"}]},



on:{
input:
_vm.Selected_PaymentMethod},

model:{
value:
_vm.payment.
Reglement,
callback:function callback(
$$v)
{
_vm.$set(
_vm.payment,
"Reglement",
$$v);

},
expression:
"payment.Reglement"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
[
_vm._v(
_vm._s(
errors[0]))])],





1);

}}],


null,
false,
4030191371)})],



1),

_vm._v(" "),
_vm.payment.Reglement=="credit card"?
_c(
"b-col",
{attrs:{md:"12"}},
[
_c(
"form",
{
attrs:{
id:"payment-form"}},


[
_c(
"label",
{
staticClass:
"leading-7 text-sm text-gray-600",
attrs:{
for:"card-element"}},


[
_vm._v(
_vm._s(
_vm.$t(
"Credit_Card_Info")))]),





_vm._v(" "),
_c("div",{
attrs:{
id:"card-element"}}),


_vm._v(" "),
_c("div",{
staticClass:
"is-invalid",
attrs:{
id:"card-errors",
role:"alert"}})])]):






_vm._e(),
_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-2",
attrs:{
lg:"12",
md:"12",
sm:"12"}},


[
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Note")}},


[
_c("b-form-textarea",{
attrs:{
id:"textarea",
rows:"3",
"max-rows":"6"},

model:{
value:_vm.payment.notes,
callback:function callback($$v){
_vm.$set(
_vm.payment,
"notes",
$$v);

},
expression:
"payment.notes"}})],



1)],


1)],


1)],


1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6"}},
[
_c(
"b-card",
[
_c(
"b-list-group",
[
_c(
"b-list-group-item",
{
staticClass:
"d-flex justify-content-between align-items-center"},

[
_vm._v(
"\n                                            "+
_vm._s(
_vm.$t("TotalProducts"))+

"\n                                            "),

_c(
"b-badge",
{
attrs:{
variant:"primary",
pill:""}},


[
_vm._v(
_vm._s(
_vm.details.length))])],





1),

_vm._v(" "),
_c(
"b-list-group-item",
{
staticClass:
"d-flex justify-content-between align-items-center"},

[
_vm._v(
"\n                                            "+
_vm._s(
_vm.$t("OrderTax"))+

"\n                                            "),

_c(
"span",
{
staticClass:
"font-weight-bold"},

[
_vm._v(
_vm._s(
_vm.currentUser.
currency)+

"\n                                                "+
_vm._s(
_vm.formatNumber(
_vm.sale.TaxNet,
2))+


" ("+
_vm._s(
_vm.sale.tax_rate)+

" %)")])]),





_vm._v(" "),
_c(
"b-list-group-item",
{
staticClass:
"d-flex justify-content-between align-items-center"},

[
_vm._v(
"\n                                            "+
_vm._s(
_vm.$t("Discount"))+

"\n                                            "),

_c(
"span",
{
staticClass:
"font-weight-bold"},

[
_vm._v(
_vm._s(
_vm.currentUser.
currency)+

"\n                                                "+
_vm._s(
_vm.formatNumber(
_vm.sale.discount,
2)))])]),







_vm._v(" "),
_vm.typePosCurrent===
"create_sale_online"?
_c(
"b-list-group-item",
{
staticClass:
"d-flex justify-content-between align-items-center"},

[
_vm._v(
"\n                                            "+
_vm._s(
_vm.$t("Shipping"))+

"\n                                            "),

_c(
"span",
{
staticClass:
"font-weight-bold"},

[
_vm._v(
_vm._s(
_vm.currentUser.
currency)+

"\n                                                "+
_vm._s(
_vm.formatNumber(
_vm.sale.
shipping,
2)))])]):







_vm._e(),
_vm._v(" "),
_c(
"b-list-group-item",
{
staticClass:
"d-flex justify-content-between align-items-center"},

[
_vm._v(
"\n                                            "+
_vm._s(_vm.$t("Total"))+
"\n                                            "),

_c(
"span",
{
staticClass:
"font-weight-bold"},

[
_vm._v(
_vm._s(
_vm.currentUser.
currency)+

"\n                                                "+
_vm._s(
_vm.formatNumber(
_vm.GrandTotal,
2)))])])],








1)],


1)],


1),

_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-3",
attrs:{md:"12"}},

[
_c(
"b-button",
{
attrs:{
variant:"primary",
type:"submit",
disabled:_vm.paymentProcessing}},


[
_vm._v(
_vm._s(_vm.$t("submit"))+
"\n                                ")]),



_vm._v(" "),
_vm.paymentProcessing?
_vm._m(0):
_vm._e()],

1)],


1)],


1)],


1)],


1),

_vm._v(" "),
_c(
"validation-observer",
{ref:"Create_Customer"},
[
_c(
"b-modal",
{
attrs:{
"no-close-on-backdrop":true,
scrollable:"",
"hide-footer":"",
size:"lg",
id:"New_Customer",
title:_vm.$t("Add")}},


[
_c(
"b-form",
{
on:{
submit:function submit($event){
$event.preventDefault();
return _vm.Submit_Customer.apply(
null,
arguments);

}}},


[
_c(
"b-row",
[
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Name Customer",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t(
"CustomerName")}},



[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"name-feedback",
label:"name"},

model:{
value:
_vm.client.name,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"name",
$$v);

},
expression:
"client.name"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:"name-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                        ")])],




1)];


}}],


null,
false,
1643509549)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Email customer",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Email")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Email-feedback",
label:"Email"},

model:{
value:
_vm.client.email,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"email",
$$v);

},
expression:
"client.email"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:"Email-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                                    ")])],




1)];


}}],


null,
false,
751580770)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Phone Customer",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Phone")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Phone-feedback",
label:"Phone"},

model:{
value:
_vm.client.phone,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"phone",
$$v);

},
expression:
"client.phone"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:"Phone-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                        ")])],




1)];


}}],


null,
false,
4012460018)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Country customer",
rules:{required:false}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Country")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Country-feedback",
label:"Country"},

model:{
value:
_vm.client.country,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"country",
$$v);

},
expression:
"client.country"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Country-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                        ")])],




1)];


}}],


null,
false,
730903558)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"City Customer",
rules:{required:false}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("City")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"City-feedback",
label:"City"},

model:{
value:
_vm.client.city,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"city",
$$v);

},
expression:
"client.city"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:"City-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                        ")])],




1)];


}}],


null,
false,
2498585001)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"12",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Phone2 Customer",
rules:{required:false}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Phone2")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Phone2-feedback",
label:"Phone2"},

model:{
value:
_vm.client.phone2,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"phone2",
$$v);

},
expression:
"client.phone2"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Phone2-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                        ")])],




1)];


}}],


null,
false,
2870733376)})],



1),

_vm._v(" "),
_c(
"b-col",
{attrs:{md:"6",sm:"12"}},
[
_c("validation-provider",{
attrs:{
name:"Adress customer",
rules:{required:true}},

scopedSlots:_vm._u(
[
{
key:"default",
fn:function fn(validationContext){
return [
_c(
"b-form-group",
{
attrs:{
label:_vm.$t("Adress")}},


[
_c("b-form-input",{
attrs:{
state:_vm.getValidationState(
validationContext),

"aria-describedby":
"Adress-feedback",
label:"Adress"},

model:{
value:
_vm.client.adresse,
callback:function callback(
$$v)
{
_vm.$set(
_vm.client,
"adresse",
$$v);

},
expression:
"client.adresse"}}),


_vm._v(" "),
_c(
"b-form-invalid-feedback",
{
attrs:{
id:
"Adress-feedback"}},


[
_vm._v(
_vm._s(
validationContext.
errors[0])+

"\n                                                                        ")])],




1)];


}}],


null,
false,
1165099577)})],



1),

_vm._v(" "),
_c(
"b-col",
{
staticClass:"mt-3",
attrs:{md:"12"}},

[
_c(
"b-button",
{
attrs:{
variant:"primary",
type:"submit"}},


[_vm._v(_vm._s(_vm.$t("submit")))])],


1)],


1)],


1)],


1)],


1)],


1):

_vm._e()],

1),

_vm._v(" "),
_c("vue-internet-checker",{
on:{status:_vm.status,event:_vm.event}})],


1);

};
var staticRenderFns=[
function(){
var _vm=this;
var _h=_vm.$createElement;
var _c=_vm._self._c||_h;
return _c("div",{staticClass:"typo__p"},[
_c("div",{staticClass:"spinner sm spinner-primary mt-3"})]);

}];

render._withStripped=true;



/***/},

/***/"./resources/src/utils/index.js":




function resourcesSrcUtilsIndexJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
var toggleFullScreen=function toggleFullScreen(){
var doc=window.document;
var docEl=doc.documentElement;
var requestFullScreen=docEl.requestFullscreen||docEl.mozRequestFullScreen||docEl.webkitRequestFullScreen||docEl.msRequestFullscreen;
var cancelFullScreen=doc.exitFullscreen||doc.mozCancelFullScreen||doc.webkitExitFullscreen||doc.msExitFullscreen;

if(!doc.fullscreenElement&&!doc.mozFullScreenElement&&!doc.webkitFullscreenElement&&!doc.msFullscreenElement){
requestFullScreen.call(docEl);
}else {
cancelFullScreen.call(doc);
}
};

/* harmony default export */__webpack_exports__["default"]={
toggleFullScreen:toggleFullScreen};


/***/},

/***/"./resources/src/views/app/pages/pos.vue":




function resourcesSrcViewsAppPagesPosVue(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! ./pos.vue?vue&type=template&id=4cc49487& */"./resources/src/views/app/pages/pos.vue?vue&type=template&id=4cc49487&");
/* harmony import */var _pos_vue_vue_type_script_lang_js___WEBPACK_IMPORTED_MODULE_1__=__webpack_require__(/*! ./pos.vue?vue&type=script&lang=js& */"./resources/src/views/app/pages/pos.vue?vue&type=script&lang=js&");
/* empty/unused harmony star reexport */ /* harmony import */var _pos_vue_vue_type_style_index_0_lang_css___WEBPACK_IMPORTED_MODULE_2__=__webpack_require__(/*! ./pos.vue?vue&type=style&index=0&lang=css& */"./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&");
/* harmony import */var _node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_3__=__webpack_require__(/*! ../../../../../node_modules/vue-loader/lib/runtime/componentNormalizer.js */"./node_modules/vue-loader/lib/runtime/componentNormalizer.js");






/* normalize component */

var component=Object(_node_modules_vue_loader_lib_runtime_componentNormalizer_js__WEBPACK_IMPORTED_MODULE_3__["default"])(
_pos_vue_vue_type_script_lang_js___WEBPACK_IMPORTED_MODULE_1__["default"],
_pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__["render"],
_pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"],
false,
null,
null,
null);
component.options.__file="resources/src/views/app/pages/pos.vue";
/* harmony default export */__webpack_exports__["default"]=component.exports;

/***/},

/***/"./resources/src/views/app/pages/pos.vue?vue&type=script&lang=js&":




function resourcesSrcViewsAppPagesPosVueVueTypeScriptLangJs(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_script_lang_js___WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/babel-loader/lib??ref--4-0!../../../../../node_modules/vue-loader/lib??vue-loader-options!./pos.vue?vue&type=script&lang=js& */"./node_modules/babel-loader/lib/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=script&lang=js&");
/* empty/unused harmony star reexport */ /* harmony default export */__webpack_exports__["default"]=_node_modules_babel_loader_lib_index_js_ref_4_0_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_script_lang_js___WEBPACK_IMPORTED_MODULE_0__["default"];

/***/},

/***/"./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&":




function resourcesSrcViewsAppPagesPosVueVueTypeStyleIndex0LangCss(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_style_loader_index_js_node_modules_css_loader_index_js_ref_6_1_node_modules_vue_loader_lib_loaders_stylePostLoader_js_node_modules_postcss_loader_src_index_js_ref_6_2_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_style_index_0_lang_css___WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/style-loader!../../../../../node_modules/css-loader??ref--6-1!../../../../../node_modules/vue-loader/lib/loaders/stylePostLoader.js!../../../../../node_modules/postcss-loader/src??ref--6-2!../../../../../node_modules/vue-loader/lib??vue-loader-options!./pos.vue?vue&type=style&index=0&lang=css& */"./node_modules/style-loader/index.js!./node_modules/css-loader/index.js?!./node_modules/vue-loader/lib/loaders/stylePostLoader.js!./node_modules/postcss-loader/src/index.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=style&index=0&lang=css&");
/* harmony reexport (unknown) */for(var __WEBPACK_IMPORT_KEY__ in _node_modules_style_loader_index_js_node_modules_css_loader_index_js_ref_6_1_node_modules_vue_loader_lib_loaders_stylePostLoader_js_node_modules_postcss_loader_src_index_js_ref_6_2_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_style_index_0_lang_css___WEBPACK_IMPORTED_MODULE_0__){if(["default"].indexOf(__WEBPACK_IMPORT_KEY__)<0)(function(key){__webpack_require__.d(__webpack_exports__,key,function(){return _node_modules_style_loader_index_js_node_modules_css_loader_index_js_ref_6_1_node_modules_vue_loader_lib_loaders_stylePostLoader_js_node_modules_postcss_loader_src_index_js_ref_6_2_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_style_index_0_lang_css___WEBPACK_IMPORTED_MODULE_0__[key];});})(__WEBPACK_IMPORT_KEY__);}


/***/},

/***/"./resources/src/views/app/pages/pos.vue?vue&type=template&id=4cc49487&":




function resourcesSrcViewsAppPagesPosVueVueTypeTemplateId4cc49487(module,__webpack_exports__,__webpack_require__){
__webpack_require__.r(__webpack_exports__);
/* harmony import */var _node_modules_vue_loader_lib_loaders_templateLoader_js_vue_loader_options_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__=__webpack_require__(/*! -!../../../../../node_modules/vue-loader/lib/loaders/templateLoader.js??vue-loader-options!../../../../../node_modules/vue-loader/lib??vue-loader-options!./pos.vue?vue&type=template&id=4cc49487& */"./node_modules/vue-loader/lib/loaders/templateLoader.js?!./node_modules/vue-loader/lib/index.js?!./resources/src/views/app/pages/pos.vue?vue&type=template&id=4cc49487&");
/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"render",function(){return _node_modules_vue_loader_lib_loaders_templateLoader_js_vue_loader_options_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__["render"];});

/* harmony reexport (safe) */__webpack_require__.d(__webpack_exports__,"staticRenderFns",function(){return _node_modules_vue_loader_lib_loaders_templateLoader_js_vue_loader_options_node_modules_vue_loader_lib_index_js_vue_loader_options_pos_vue_vue_type_template_id_4cc49487___WEBPACK_IMPORTED_MODULE_0__["staticRenderFns"];});



/***/}}]);

}());
